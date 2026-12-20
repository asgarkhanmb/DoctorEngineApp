using System.Text.RegularExpressions;
using DoctorEngineAndroid.Localization;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// Tətbiq daxili keçidlər — bir yerdən: bildirişə toxunma (panel / push), paylaşılan link (deep link),
/// QR skan. Dəstəklənən ünvanlar:
///   doctorengine://reel/5?comments=1     https://doctorengine.az/reel/?id=5
///   doctorengine://repair/12             (rezervasiya Id-si — "Təmirlərim")
///   doctorengine://track/{32 hex}        https://doctorengine.az/track/?c={32 hex}   və ya sadəcə kod
///   doctorengine://warranty/{kod}        https://doctorengine.az/warranty/?c={kod}  və ya sadəcə kod (10 simvol)
///   doctorengine://vehicle/3, doctorengine://review-new?reservation=12, doctorengine://reviews,
///   doctorengine://admin-reviews, doctorengine://chat, doctorengine://notifications
/// </summary>
public static class AppNavigator
{
    public const string Scheme = "doctorengine";

    private static readonly Regex TrackingCode = new("^[0-9a-fA-F]{32}$", RegexOptions.Compiled);
    private static readonly Regex WarrantyCode = new("^[A-HJ-NP-Za-hj-np-z2-9]{10}$", RegexOptions.Compiled);

    /// <summary>Bildiriş növünə görə açılacaq ünvan (tətbiqdaxili siyahı, panel bildirişi, push).</summary>
    public static string? RouteFor(string? type, int? reelId, int? refId, string? refCode, string? conversation = null) => type switch
    {
        "reel_like" when reelId != null => $"{Scheme}://reel/{reelId}",
        "reel_comment" or "comment_reply" or "comment_like" when reelId != null => $"{Scheme}://reel/{reelId}?comments=1",
        "repair_stage" or "reservation_reminder" when refId != null => $"{Scheme}://repair/{refId}",
        "vehicle_due" when refId != null => $"{Scheme}://vehicle/{refId}",
        "warranty_expiring" when !string.IsNullOrEmpty(refCode) => $"{Scheme}://warranty/{refCode}",
        "review_request" when refId != null => $"{Scheme}://review-new?reservation={refId}",
        "review_approved" => $"{Scheme}://reviews",
        "review_new" => $"{Scheme}://admin-reviews",
        "chat" => $"{Scheme}://chat" + (string.IsNullOrEmpty(conversation) ? "" : "?c=" + Uri.EscapeDataString(conversation)),
        _ => null
    };

    /// <summary>Push məlumatından (FCM data / APNs userInfo) ünvan.</summary>
    public static string? RouteFromData(Func<string, string?> get)
    {
        static int? Int(string? s) => int.TryParse(s, out var v) ? v : null;
        return RouteFor(get("type"), Int(get("reel")), Int(get("ref")), get("code"), get("conversation"));
    }

    /// <summary>Ünvanı / QR mətnini açır. Tanınmırsa false.</summary>
    public static bool CanOpen(string? text) => Parse(text) != null;

    public static void Open(string? text) => MainThread.BeginInvokeOnMainThread(async () =>
    {
        try { await OpenAsync(text); }
        catch (Exception ex) { CrashLog.Write(ex, "AppNavigator"); }
    });

    public static async Task<bool> OpenAsync(string? text)
    {
        var target = Parse(text);
        if (target == null) return false;

        // Soyuq açılış: Shell hazır olsun
        for (var i = 0; i < 30 && Shell.Current == null; i++) await Task.Delay(150);
        if (Shell.Current == null) return false;
        var services = IPlatformApplication.Current!.Services;
        var (kind, arg, query) = target.Value;

        switch (kind)
        {
            case "reel" when int.TryParse(arg, out var reelId):
                await Shell.Current.GoToAsync("//reels");
                await services.GetRequiredService<ViewModels.ReelsViewModel>().ShowReelAsync(reelId, query.ContainsKey("comments"));
                break;
            case "repair" when int.TryParse(arg, out var rid):
                await Shell.Current.GoToAsync($"repair?id={rid}");
                break;
            case "track":
                // Usta skan edir — mərhələ idarəsi; müştəri — izləmə səhifəsi
                if (services.GetRequiredService<AuthService>().User?.IsAdmin == true)
                {
                    try
                    {
                        var scan = await services.GetRequiredService<CareClient>().ScanAsync(arg);
                        await Shell.Current.GoToAsync($"admin-repair?id={scan.Id}");
                        break;
                    }
                    catch (ApiException) { /* tapılmadı — müştəri görünüşü */ }
                }
                await Shell.Current.GoToAsync($"repair?code={arg}");
                break;
            case "warranty":
                await Shell.Current.GoToAsync($"warranty?code={arg.ToUpperInvariant()}");
                break;
            case "vehicle" when int.TryParse(arg, out var vid):
                await Shell.Current.GoToAsync($"vehicle?id={vid}");
                break;
            case "review-new":
                await Shell.Current.GoToAsync("review-new" + (query.TryGetValue("reservation", out var r) ? $"?reservation={r}" : ""));
                break;
            case "reviews":
            case "admin-reviews":
            case "garage":
            case "warranties":
            case "repairs":
            case "contact":
                await Shell.Current.GoToAsync(kind);
                break;
            case "chat":
                await Shell.Current.GoToAsync("//chat");
                break;
            case "notifications":
                await Shell.Current.GoToAsync("//notifications");
                break;
            default:
                return false;
        }
        _ = services.GetRequiredService<ViewModels.NotificationsViewModel>().RefreshCountAsync();
        return true;
    }

    /// <returns>(növ, arqument, sorğu parametrləri)</returns>
    public static (string Kind, string Arg, Dictionary<string, string> Query)? Parse(string? text)
    {
        var t = text?.Trim();
        if (string.IsNullOrEmpty(t)) return null;

        // Sadəcə kod (QR-da və ya əl ilə yazılıb)
        if (TrackingCode.IsMatch(t)) return ("track", t.ToLowerInvariant(), new());
        var compact = t.Replace("-", "").Replace(" ", "");
        if (WarrantyCode.IsMatch(compact)) return ("warranty", compact.ToUpperInvariant(), new());

        if (!Uri.TryCreate(t, UriKind.Absolute, out var uri)) return null;
        var query = ParseQuery(uri.Query);

        if (uri.Scheme == Scheme)
        {
            // doctorengine://reel/5 → Host = "reel", Path = "/5"
            var arg = uri.AbsolutePath.Trim('/');
            return (uri.Host.ToLowerInvariant(), Uri.UnescapeDataString(arg), query);
        }

        if (uri.Scheme is "http" or "https")
        {
            // Saytın linkləri: /reel/?id=5, /track/?c=..., /warranty/?c=...
            var first = uri.AbsolutePath.Trim('/').Split('/')[0].ToLowerInvariant();
            switch (first)
            {
                case "reel" when query.TryGetValue("id", out var id): return ("reel", id, query);
                case "track" when query.TryGetValue("c", out var c) && TrackingCode.IsMatch(c): return ("track", c.ToLowerInvariant(), query);
                case "warranty" when query.TryGetValue("c", out var w) && WarrantyCode.IsMatch(w): return ("warranty", w.ToUpperInvariant(), query);
            }
        }
        return null;
    }

    private static Dictionary<string, string> ParseQuery(string query)
    {
        var result = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
        foreach (var part in query.TrimStart('?').Split('&', StringSplitOptions.RemoveEmptyEntries))
        {
            var kv = part.Split('=', 2);
            result[Uri.UnescapeDataString(kv[0])] = kv.Length > 1 ? Uri.UnescapeDataString(kv[1]) : "1";
        }
        return result;
    }

    /// <summary>QR skan et və nəticəni aç (tanınmırsa — xəbərdarlıq).</summary>
    public static async Task ScanAndOpenAsync()
    {
        var text = await QrScanner.ScanAsync();
        if (text == null) return;
        if (!await OpenAsync(text))
            await Shell.Current.DisplayAlertAsync(Lang.T("scan_title"), Lang.T("scan_unknown"), Lang.T("common_close"));
    }
}
