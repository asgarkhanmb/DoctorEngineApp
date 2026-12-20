namespace DoctorEngineAndroid.Services;

/// <summary>
/// Dərhal gələn push bildirişləri: Android — Firebase Cloud Messaging, iOS — APNs.
/// Token serverə (api/v1/devices) yalnız daxil olmuş istifadəçi üçün göndərilir; çıxışda silinir.
/// Firebase qurulmayıbsa (google-services.json yoxdur) — heç nə etmir, tətbiq 15 dəqiqəlik yoxlama ilə işləyir.
/// </summary>
public static class PushRegistration
{
    private const string TokenKey = "push_token";
    private const string PlatformKey = "push_platform";
    private const string SentForKey = "push_sent_for";

    public static string? Token => Preferences.Default.Get<string?>(TokenKey, null);

    /// <summary>Token serverdə qeydiyyatdadır və server bu platformaya push göndərə bilir — panel yoxlaması təkrar göstərməsin.</summary>
    public static bool ServerPushActive => Preferences.Default.Get("push_active", false) && !string.IsNullOrEmpty(Preferences.Default.Get(SentForKey, ""));

    /// <summary>Tətbiq açılanda və girişdən sonra çağırılır.</summary>
    public static void Start()
    {
        try
        {
#if ANDROID
            StartAndroid();
#elif IOS
            MainThread.BeginInvokeOnMainThread(() => UIKit.UIApplication.SharedApplication.RegisterForRemoteNotifications());
#endif
        }
        catch (Exception ex) { CrashLog.Write(ex, "Push.Start"); }
    }

    /// <summary>Platforma yeni token verdi (Firebase OnNewToken / iOS RegisteredForRemoteNotifications).</summary>
    public static void OnToken(string platform, string token)
    {
        Preferences.Default.Set(TokenKey, token);
        Preferences.Default.Set(PlatformKey, platform);
        _ = SendAsync(force: true);
    }

    /// <summary>Tokeni serverə göndərir (hər istifadəçi üçün bir dəfə; token dəyişəndə yenidən).</summary>
    public static async Task SendAsync(bool force = false)
    {
        try
        {
            var token = Token;
            var platform = Preferences.Default.Get(PlatformKey, "android");
            if (string.IsNullOrEmpty(token)) return;
            var services = IPlatformApplication.Current?.Services;
            var auth = services?.GetService<AuthService>();
            if (auth?.IsLoggedIn != true || auth.User == null) return;

            var sentFor = $"{auth.User.UserName}|{token}|{Localization.Lang.Current.Code}";
            if (!force && Preferences.Default.Get(SentForKey, "") == sentFor) return;
            await services!.GetRequiredService<CareClient>().RegisterDeviceAsync(token, platform);
            Preferences.Default.Set(SentForKey, sentFor);
            var config = await services!.GetRequiredService<ApiClient>().GetAsync<Dictionary<string, bool>>("api/v1/devices/config");
            Preferences.Default.Set("push_active", config.TryGetValue(platform, out var on) && on);
        }
        catch (Exception ex) { CrashLog.Write(ex, "Push.Send"); }
    }

    /// <summary>Çıxışdan ƏVVƏL: bu cihaza bildiriş getməsin.</summary>
    public static async Task UnregisterAsync()
    {
        try
        {
            var token = Token;
            if (string.IsNullOrEmpty(token)) return;
            Preferences.Default.Remove(SentForKey);
            await IPlatformApplication.Current!.Services.GetRequiredService<CareClient>()
                .UnregisterDeviceAsync(token, Preferences.Default.Get(PlatformKey, "android"));
        }
        catch (Exception ex) { CrashLog.Write(ex, "Push.Unregister"); }
    }

#if ANDROID
    private static void StartAndroid()
    {
        var context = Platform.AppContext;
        // google-services.json yoxdursa Firebase avtomatik qurulmur — push söndürülüb
        if (Firebase.FirebaseApp.GetApps(context).Count == 0 && Firebase.FirebaseApp.InitializeApp(context) == null) return;

        Firebase.Messaging.FirebaseMessaging.Instance.GetToken()
            .AddOnSuccessListener(new TokenListener(token =>
            {
                if (!string.IsNullOrEmpty(token)) OnToken("android", token);
            }));
    }

    private sealed class TokenListener : Java.Lang.Object, Android.Gms.Tasks.IOnSuccessListener
    {
        private readonly Action<string?> _action;
        public TokenListener(Action<string?> action) => _action = action;
        public void OnSuccess(Java.Lang.Object? result) => _action(result?.ToString());
    }
#endif
}
