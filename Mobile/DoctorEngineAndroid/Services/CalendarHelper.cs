using System.Globalization;
using System.Text;
using DoctorEngineAndroid.Localization;

namespace DoctorEngineAndroid.Services;

/// <summary>
/// Rezervasiyanı telefonun təqviminə əlavə etmək — bir gün (və bir saat) əvvəl xatırlatma ilə.
/// Android — təqvim tətbiqinin "yeni hadisə" ekranı (icazə lazım deyil; xatırlatma təqvimin standart ayarındandır,
///   bir gün əvvəlki xatırlatmanı isə server bildirişi göndərir);
/// iOS — EventKit ilə birbaşa (xatırlatmalar: 1 gün və 1 saat əvvəl);
/// Windows — .ics faylı (Outlook / Təqvim tətbiqi açır).
/// </summary>
public static class CalendarHelper
{
    /// <param name="start">Bakı vaxtı ilə başlama.</param>
    public static async Task<bool> AddAsync(string title, DateTime start, TimeSpan duration, string? location, string? notes)
    {
        // Bakı vaxtı (UTC+4) → UTC
        var startUtc = DateTime.SpecifyKind(start.AddHours(-4), DateTimeKind.Utc);
        var endUtc = startUtc + duration;
        try
        {
#if ANDROID
            var intent = new Android.Content.Intent(Android.Content.Intent.ActionInsert)
                .SetData(Android.Provider.CalendarContract.Events.ContentUri)!
                .PutExtra(Android.Provider.CalendarContract.ExtraEventBeginTime, new DateTimeOffset(startUtc).ToUnixTimeMilliseconds())
                .PutExtra(Android.Provider.CalendarContract.ExtraEventEndTime, new DateTimeOffset(endUtc).ToUnixTimeMilliseconds())
                .PutExtra("title", title)
                .PutExtra("description", notes ?? "")
                .PutExtra("eventLocation", location ?? "")
                .PutExtra("hasAlarm", 1)
                .AddFlags(Android.Content.ActivityFlags.NewTask);
            Platform.AppContext.StartActivity(intent);
            return true;
#elif IOS
            return await AddIosAsync(title, startUtc, endUtc, location, notes);
#else
            var path = Path.Combine(FileSystem.CacheDirectory, "doctorengine-rezervasiya.ics");
            await File.WriteAllTextAsync(path, Ics(title, startUtc, endUtc, location, notes), Encoding.UTF8);
            await Launcher.Default.OpenAsync(new OpenFileRequest(title, new ReadOnlyFile(path)));
            return true;
#endif
        }
        catch (Exception ex)
        {
            CrashLog.Write(ex, "Calendar.Add");
            await Shell.Current.DisplayAlertAsync(Lang.T("common_error"), Lang.T("cal_failed"), Lang.T("common_close"));
            return false;
        }
    }

#if IOS
    private static async Task<bool> AddIosAsync(string title, DateTime startUtc, DateTime endUtc, string? location, string? notes)
    {
        var store = new EventKit.EKEventStore();
        bool granted;
        if (OperatingSystem.IsIOSVersionAtLeast(17))
            granted = (await store.RequestWriteOnlyAccessToEventsAsync()).Item1;
        else
            granted = (await store.RequestAccessAsync(EventKit.EKEntityType.Event)).Item1;
        if (!granted)
        {
            await MainThread.InvokeOnMainThreadAsync(() =>
                Shell.Current.DisplayAlertAsync(Lang.T("cal_title"), Lang.T("cal_denied"), Lang.T("common_close")));
            return false;
        }

        var ev = EventKit.EKEvent.FromStore(store);
        ev.Title = title;
        ev.Location = location;
        ev.Notes = notes;
        ev.StartDate = (Foundation.NSDate)startUtc;
        ev.EndDate = (Foundation.NSDate)endUtc;
        ev.Calendar = store.DefaultCalendarForNewEvents;
        ev.AddAlarm(EventKit.EKAlarm.FromTimeInterval(-24 * 3600));   // bir gün əvvəl
        ev.AddAlarm(EventKit.EKAlarm.FromTimeInterval(-3600));        // bir saat əvvəl
        var ok = store.SaveEvent(ev, EventKit.EKSpan.ThisEvent, true, out var error);
        if (!ok) CrashLog.Write(new Exception(error?.LocalizedDescription), "Calendar.iOS");
        await MainThread.InvokeOnMainThreadAsync(() =>
            Shell.Current.DisplayAlertAsync(Lang.T("cal_title"), ok ? Lang.T("cal_added") : Lang.T("cal_failed"), Lang.T("common_close")));
        return ok;
    }
#endif

    /// <summary>iCalendar (.ics) — 1 gün və 1 saat əvvəl xatırlatma ilə.</summary>
    public static string Ics(string title, DateTime startUtc, DateTime endUtc, string? location, string? notes)
    {
        static string F(DateTime d) => d.ToString("yyyyMMdd'T'HHmmss'Z'", CultureInfo.InvariantCulture);
        static string E(string? s) => (s ?? "").Replace("\\", "\\\\").Replace(";", "\\;").Replace(",", "\\,").Replace("\r", "").Replace("\n", "\\n");
        return string.Join("\r\n",
            "BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//DoctorEngine//App//AZ", "BEGIN:VEVENT",
            "UID:" + Guid.NewGuid().ToString("N") + "@doctorengine.az",
            "DTSTAMP:" + F(DateTime.UtcNow), "DTSTART:" + F(startUtc), "DTEND:" + F(endUtc),
            "SUMMARY:" + E(title), "LOCATION:" + E(location), "DESCRIPTION:" + E(notes),
            "BEGIN:VALARM", "TRIGGER:-P1D", "ACTION:DISPLAY", "DESCRIPTION:" + E(title), "END:VALARM",
            "BEGIN:VALARM", "TRIGGER:-PT1H", "ACTION:DISPLAY", "DESCRIPTION:" + E(title), "END:VALARM",
            "END:VEVENT", "END:VCALENDAR") + "\r\n";
    }
}
