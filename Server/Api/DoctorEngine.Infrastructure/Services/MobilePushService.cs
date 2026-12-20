using System.Net;
using System.Net.Http.Headers;
using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using System.Text.Json.Nodes;
using DoctorEngineApp.Helpers;
using Microsoft.Extensions.Hosting;
using Microsoft.Extensions.Options;

namespace DoctorEngineApp.Services
{
    /// <summary>Bir cihaza göndəriləcək bildiriş.</summary>
    public sealed record MobilePushMessage(string Title, string Body, IReadOnlyDictionary<string, string> Data, int? Badge = null);

    /// <summary>
    /// Mobil push: Android — Firebase Cloud Messaging HTTP v1, iOS — APNs (HTTP/2, .p8 açar).
    /// Heç bir əlavə paket istifadə olunmur: OAuth (RS256) və APNs (ES256) JWT-ləri burada imzalanır.
    /// Tək nüsxədir (Singleton) — giriş tokenləri yaddaşda saxlanılır.
    /// </summary>
    public class MobilePushService
    {
        private const string FcmScope = "https://www.googleapis.com/auth/firebase.messaging";

        private readonly MobilePushOptions _options;
        private readonly IHttpClientFactory _http;
        private readonly ILogger<MobilePushService> _logger;
        private readonly string _contentRoot;

        // FCM
        private readonly SemaphoreSlim _fcmLock = new(1, 1);
        private FcmAccount? _fcm;
        private string? _fcmAccessToken;
        private DateTimeOffset _fcmExpires;

        // APNs
        private readonly object _apnsLock = new();
        private ECDsa? _apnsKey;
        private string? _apnsJwt;
        private DateTimeOffset _apnsJwtIssued;

        public MobilePushService(IOptions<MobilePushOptions> options, IHttpClientFactory http, ILogger<MobilePushService> logger, IHostEnvironment env)
        {
            _options = options.Value;
            _http = http;
            _logger = logger;
            _contentRoot = env.ContentRootPath;
            _fcm = LoadFcmAccount();
            _apnsKey = LoadApnsKey();
        }

        public bool FcmConfigured => _fcm != null;
        public bool ApnsConfigured => _apnsKey != null && !string.IsNullOrWhiteSpace(_options.Apns.KeyId) && !string.IsNullOrWhiteSpace(_options.Apns.TeamId);
        public bool IsConfigured => FcmConfigured || ApnsConfigured;

        /// <summary>Göndərir; etibarsız (silinmiş tətbiq, köhnə) tokenləri qaytarır — çağıran bazadan silir.</summary>
        public async Task<bool> SendAsync(string platform, string token, MobilePushMessage message, CancellationToken ct = default)
        {
            try
            {
                return platform == "ios"
                    ? await SendApnsAsync(token, message, ct)
                    : await SendFcmAsync(token, message, ct);
            }
            catch (Exception ex)
            {
                _logger.LogWarning(ex, "Mobil push göndərilmədi ({Platform})", platform);
                return true;   // şəbəkə xətası — token etibarlı sayılır
            }
        }

        // ================= FCM (Android) =================

        private sealed record FcmAccount(string ProjectId, string ClientEmail, string TokenUri, RSA Key);

        private FcmAccount? LoadFcmAccount()
        {
            try
            {
                var json = _options.Fcm.ServiceAccountJson;
                if (string.IsNullOrWhiteSpace(json) && !string.IsNullOrWhiteSpace(_options.Fcm.ServiceAccountFile))
                {
                    var path = Path.IsPathRooted(_options.Fcm.ServiceAccountFile)
                        ? _options.Fcm.ServiceAccountFile
                        : Path.Combine(_contentRoot, _options.Fcm.ServiceAccountFile);
                    if (!File.Exists(path))
                    {
                        _logger.LogWarning("FCM service account faylı tapılmadı: {Path}", path);
                        return null;
                    }
                    json = File.ReadAllText(path);
                }
                if (string.IsNullOrWhiteSpace(json)) return null;

                var doc = JsonNode.Parse(json)!;
                var rsa = RSA.Create();
                rsa.ImportFromPem(doc["private_key"]!.GetValue<string>());
                return new FcmAccount(doc["project_id"]!.GetValue<string>(), doc["client_email"]!.GetValue<string>(),
                    doc["token_uri"]?.GetValue<string>() ?? "https://oauth2.googleapis.com/token", rsa);
            }
            catch (Exception ex)
            {
                _logger.LogError(ex, "FCM ayarları oxunmadı — Android push söndürülüb");
                return null;
            }
        }

        private async Task<string> FcmAccessTokenAsync(CancellationToken ct)
        {
            if (_fcmAccessToken != null && _fcmExpires > DateTimeOffset.UtcNow.AddMinutes(5)) return _fcmAccessToken;
            await _fcmLock.WaitAsync(ct);
            try
            {
                if (_fcmAccessToken != null && _fcmExpires > DateTimeOffset.UtcNow.AddMinutes(5)) return _fcmAccessToken;
                var now = DateTimeOffset.UtcNow.ToUnixTimeSeconds();
                var assertion = Jwt(new { alg = "RS256", typ = "JWT" },
                    new { iss = _fcm!.ClientEmail, scope = FcmScope, aud = _fcm.TokenUri, iat = now, exp = now + 3600 },
                    data => _fcm.Key.SignData(data, HashAlgorithmName.SHA256, RSASignaturePadding.Pkcs1));

                using var res = await _http.CreateClient("push").PostAsync(_fcm.TokenUri, new FormUrlEncodedContent(new Dictionary<string, string>
                {
                    ["grant_type"] = "urn:ietf:params:oauth:grant-type:jwt-bearer",
                    ["assertion"] = assertion
                }), ct);
                var body = await res.Content.ReadAsStringAsync(ct);
                if (!res.IsSuccessStatusCode) throw new InvalidOperationException("FCM OAuth: " + body);
                var node = JsonNode.Parse(body)!;
                _fcmAccessToken = node["access_token"]!.GetValue<string>();
                _fcmExpires = DateTimeOffset.UtcNow.AddSeconds(node["expires_in"]?.GetValue<int>() ?? 3600);
                return _fcmAccessToken;
            }
            finally
            {
                _fcmLock.Release();
            }
        }

        private async Task<bool> SendFcmAsync(string token, MobilePushMessage m, CancellationToken ct)
        {
            if (_fcm == null) return true;
            var payload = new
            {
                message = new
                {
                    token,
                    notification = new { title = m.Title, body = m.Body },
                    data = m.Data,
                    android = new
                    {
                        priority = "HIGH",
                        notification = new
                        {
                            channel_id = m.Data.TryGetValue("type", out var t) && t == "chat" ? "de_chat" : "de_social",
                            sound = "default",
                            tag = m.Data.TryGetValue("tag", out var tag) ? tag : null
                        }
                    }
                }
            };

            using var req = new HttpRequestMessage(HttpMethod.Post, $"https://fcm.googleapis.com/v1/projects/{_fcm.ProjectId}/messages:send")
            {
                Content = new StringContent(JsonSerializer.Serialize(payload, JsonOpts), Encoding.UTF8, "application/json")
            };
            req.Headers.Authorization = new AuthenticationHeaderValue("Bearer", await FcmAccessTokenAsync(ct));
            using var res = await _http.CreateClient("push").SendAsync(req, ct);
            if (res.IsSuccessStatusCode) return true;

            var error = await res.Content.ReadAsStringAsync(ct);
            // Tətbiq silinib / token köhnədir
            if (res.StatusCode == HttpStatusCode.NotFound || error.Contains("UNREGISTERED") ||
                (res.StatusCode == HttpStatusCode.BadRequest && error.Contains("registration token")))
                return false;
            if (res.StatusCode == HttpStatusCode.Unauthorized) _fcmAccessToken = null;
            _logger.LogWarning("FCM xətası {Status}: {Error}", (int)res.StatusCode, error);
            return true;
        }

        // ================= APNs (iOS) =================

        private ECDsa? LoadApnsKey()
        {
            try
            {
                var pem = _options.Apns.PrivateKey;
                if (string.IsNullOrWhiteSpace(pem) && !string.IsNullOrWhiteSpace(_options.Apns.KeyFile))
                {
                    var path = Path.IsPathRooted(_options.Apns.KeyFile) ? _options.Apns.KeyFile : Path.Combine(_contentRoot, _options.Apns.KeyFile);
                    if (!File.Exists(path))
                    {
                        _logger.LogWarning("APNs açar faylı tapılmadı: {Path}", path);
                        return null;
                    }
                    pem = File.ReadAllText(path);
                }
                if (string.IsNullOrWhiteSpace(pem)) return null;
                var key = ECDsa.Create();
                key.ImportFromPem(pem);
                return key;
            }
            catch (Exception ex)
            {
                _logger.LogError(ex, "APNs açarı oxunmadı — iOS push söndürülüb");
                return null;
            }
        }

        private string ApnsJwt()
        {
            lock (_apnsLock)
            {
                // Apple: token 20–60 dəqiqədə bir yenilənməlidir
                if (_apnsJwt != null && _apnsJwtIssued > DateTimeOffset.UtcNow.AddMinutes(-40)) return _apnsJwt;
                _apnsJwtIssued = DateTimeOffset.UtcNow;
                _apnsJwt = Jwt(new { alg = "ES256", kid = _options.Apns.KeyId },
                    new { iss = _options.Apns.TeamId, iat = _apnsJwtIssued.ToUnixTimeSeconds() },
                    data => _apnsKey!.SignData(data, HashAlgorithmName.SHA256));   // IEEE P1363 — JWT-nin istədiyi format
                return _apnsJwt;
            }
        }

        private async Task<bool> SendApnsAsync(string token, MobilePushMessage m, CancellationToken ct)
        {
            if (!ApnsConfigured) return true;
            var host = _options.Apns.Production ? "https://api.push.apple.com" : "https://api.sandbox.push.apple.com";

            var body = new JsonObject
            {
                ["aps"] = new JsonObject
                {
                    ["alert"] = new JsonObject { ["title"] = m.Title, ["body"] = m.Body },
                    ["sound"] = "default",
                    ["thread-id"] = m.Data.TryGetValue("type", out var t) ? t : "de",
                }
            };
            if (m.Badge is int badge) body["aps"]!["badge"] = badge;
            foreach (var (k, v) in m.Data) body[k] = v;

            using var req = new HttpRequestMessage(HttpMethod.Post, $"{host}/3/device/{token}")
            {
                Version = HttpVersion.Version20,
                VersionPolicy = HttpVersionPolicy.RequestVersionExact,
                Content = new StringContent(body.ToJsonString(), Encoding.UTF8, "application/json")
            };
            req.Headers.TryAddWithoutValidation("authorization", "bearer " + ApnsJwt());
            req.Headers.TryAddWithoutValidation("apns-topic", _options.Apns.BundleId);
            req.Headers.TryAddWithoutValidation("apns-push-type", "alert");
            req.Headers.TryAddWithoutValidation("apns-priority", "10");

            using var res = await _http.CreateClient("push").SendAsync(req, ct);
            if (res.IsSuccessStatusCode) return true;
            var error = await res.Content.ReadAsStringAsync(ct);
            if (res.StatusCode == HttpStatusCode.Gone || error.Contains("BadDeviceToken") || error.Contains("Unregistered"))
                return false;
            if (error.Contains("ExpiredProviderToken")) lock (_apnsLock) _apnsJwt = null;
            _logger.LogWarning("APNs xətası {Status}: {Error}", (int)res.StatusCode, error);
            return true;
        }

        // ================= JWT =================

        private static readonly JsonSerializerOptions JsonOpts = new()
        {
            DefaultIgnoreCondition = System.Text.Json.Serialization.JsonIgnoreCondition.WhenWritingNull
        };

        private static string Jwt(object header, object claims, Func<byte[], byte[]> sign)
        {
            var head = B64(JsonSerializer.SerializeToUtf8Bytes(header, JsonOpts));
            var body = B64(JsonSerializer.SerializeToUtf8Bytes(claims, JsonOpts));
            var unsigned = head + "." + body;
            return unsigned + "." + B64(sign(Encoding.ASCII.GetBytes(unsigned)));
        }

        private static string B64(byte[] data) => Convert.ToBase64String(data).TrimEnd('=').Replace('+', '-').Replace('/', '_');
    }
}
