using System.Globalization;
using System.Text.RegularExpressions;
using DoctorEngineAndroid.Localization;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// Xəritə və naviqasiya: "Yol göstər" (Google Maps / Waze / Apple Maps), bir toxunuşla zəng, WhatsApp.
/// Koordinatlar saytdakı xəritə linkindən (Google Maps embed / link) götürülür; yoxdursa ünvanla axtarılır.
/// </summary>
public static class Directions
{
    /// <summary>Google Maps linkindən koordinat: "!3d40.4!4d49.8", "!2d49.8!3d40.4", "@40.4,49.8", "q=40.4,49.8".</summary>
    public static (double Lat, double Lng)? Coordinates(string? mapUrl)
    {
        if (string.IsNullOrWhiteSpace(mapUrl)) return null;
        var u = Uri.UnescapeDataString(mapUrl);
        static double D(string s) => double.Parse(s, CultureInfo.InvariantCulture);

        var m = Regex.Match(u, @"!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)");
        if (m.Success) return (D(m.Groups[1].Value), D(m.Groups[2].Value));
        m = Regex.Match(u, @"!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)");   // embed: !2d=lng, !3d=lat
        if (m.Success) return (D(m.Groups[2].Value), D(m.Groups[1].Value));
        m = Regex.Match(u, @"[@=](-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)");
        if (m.Success) return (D(m.Groups[1].Value), D(m.Groups[2].Value));
        return null;
    }

    /// <summary>Hansı tətbiqlə yol göstərilsin — seçim pəncərəsi, sonra həmin tətbiq açılır.</summary>
    public static async Task NavigateAsync(string? address, string? mapUrl)
    {
        var c = Coordinates(mapUrl);
        var dest = c is { } p
            ? string.Create(CultureInfo.InvariantCulture, $"{p.Lat},{p.Lng}")
            : Uri.EscapeDataString(address ?? "DoctorEngine");

        const string google = "Google Maps", waze = "Waze", apple = "Apple Maps";
        var options = DeviceInfo.Platform == DevicePlatform.iOS ? new[] { apple, google, waze } : new[] { google, waze };
        var choice = await Shell.Current.DisplayActionSheetAsync(Lang.T("map_directions"), Lang.T("common_cancel"), null, options);
        if (choice == null || choice == Lang.T("common_cancel")) return;

        var url = choice switch
        {
            waze => c is { } w
                ? string.Create(CultureInfo.InvariantCulture, $"https://waze.com/ul?ll={w.Lat},{w.Lng}&navigate=yes")
                : $"https://waze.com/ul?q={dest}&navigate=yes",
            apple => $"http://maps.apple.com/?daddr={dest}&dirflg=d",
            _ => $"https://www.google.com/maps/dir/?api=1&destination={dest}&travelmode=driving"
        };
        await OpenUrlAsync(url);
    }

    public static async Task CallAsync(string? phone)
    {
        var p = Clean(phone);
        if (p.Length == 0) return;
        try
        {
            if (PhoneDialer.Default.IsSupported) PhoneDialer.Default.Open(p);
            else await OpenUrlAsync("tel:" + p);
        }
        catch { await OpenUrlAsync("tel:" + p); }
    }

    public static Task WhatsAppAsync(string? phone, string? text = null)
    {
        var digits = new string(Clean(phone).Where(char.IsDigit).ToArray());
        if (digits.Length == 0) return Task.CompletedTask;
        if (digits.StartsWith('0')) digits = "994" + digits[1..];   // yerli format → beynəlxalq
        return OpenUrlAsync($"https://wa.me/{digits}" + (string.IsNullOrEmpty(text) ? "" : "?text=" + Uri.EscapeDataString(text)));
    }

    public static Task EmailAsync(string? email) =>
        string.IsNullOrWhiteSpace(email) ? Task.CompletedTask : OpenUrlAsync("mailto:" + email.Trim());

    private static string Clean(string? phone) => new((phone ?? "").Where(ch => char.IsDigit(ch) || ch == '+').ToArray());

    public static async Task OpenUrlAsync(string url)
    {
        try { await Launcher.Default.OpenAsync(new Uri(url)); }
        catch { await Shell.Current.DisplayAlertAsync(Lang.T("common_open_failed_title"), Lang.T("common_open_failed"), Lang.T("common_close")); }
    }
}
