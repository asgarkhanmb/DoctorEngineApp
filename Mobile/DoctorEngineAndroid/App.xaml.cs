namespace DoctorEngineAndroid;

public partial class App : Application
{
    /// <summary>Tətbiq ekrandadırmı — arxa plandadırsa yeni bildirişlər telefonun panelinə çıxır.</summary>
    /// Android WorkManager prosesi açanda (ekran yoxdur) false qalır.
    public static bool IsInForeground { get; private set; }

    private readonly AppShell _shell;
    private readonly Services.CallCoordinator _calls;
    private readonly ViewModels.NotificationsViewModel _notifications;

    public App(AppShell shell, Services.CallCoordinator calls, ViewModels.NotificationsViewModel notifications, Services.AuthService auth)
    {
        InitializeComponent();
        _shell = shell;
        _calls = calls;
        _notifications = notifications;
        // Giriş / çıxış: push tokeni bu hesaba bağlansın, girişsiz edilmiş rezervasiyalar hesaba keçsin
        auth.Changed += (_, _) => { if (auth.IsLoggedIn) _ = AfterLoginAsync(); };
    }

    protected override Window CreateWindow(IActivationState? activationState)
    {
        var window = new Window(_shell)
        {
            Title = "DoctorEngine",
            // Desktop: telefon kimi şaquli pəncərə (alt menyu Instagram kimidir)
            Width = DeviceInfo.Platform == DevicePlatform.WinUI ? 480 : 460,
            Height = 860,
            MinimumWidth = 360,
            MinimumHeight = 600
        };
        // Windows: pəncərə fokusda deyilsə (başqa proqrama keçilib / kiçildilib) — bildirişlər Windows bildirişi kimi çıxır
        if (DeviceInfo.Platform == DevicePlatform.WinUI)
        {
            window.Activated += (_, _) => IsInForeground = true;
            window.Deactivated += (_, _) => IsInForeground = false;
        }
        return window;
    }

    protected override void OnSleep()
    {
        base.OnSleep();
        IsInForeground = false;
        Services.BiometricLock.OnBackground();
    }

    protected override void OnResume()
    {
        base.OnResume();
        IsInForeground = true;
        _ = _notifications.RefreshCountAsync();   // tətbiq önə gələndə nişan dərhal yenilənsin
        _ = Views.LockPage.ShowIfNeededAsync(coldStart: false);   // barmaq izi / Face ID (aktivdirsə)
    }

    protected override void OnStart()
    {
        base.OnStart();
        IsInForeground = true;
        // Gələn zənglər (istənilən ekranda) — daxil olubsa API-nin /callHub-a qoşul
        _ = _calls.StartAsync();
        // Bildirişlər: alt menyudakı nişan hər 30 saniyədən bir yenilənir
        _notifications.StartPolling();
        // Telefonun bildiriş paneli: icazə (Android 13+) və tətbiq bağlı olanda yoxlama (WorkManager)
        _ = Services.LocalNotifier.RequestPermissionAsync();
#if ANDROID
        Platforms.Android.NotificationsWorker.Schedule();
#endif
        // Dərhal push (Firebase / APNs) — qurulubsa token serverə göndərilir
        Services.PushRegistration.Start();
        _ = AfterLoginAsync();
        // Barmaq izi / Face ID ilə giriş aktivdirsə — tətbiq kilidli açılır
        Dispatcher.DispatchDelayed(TimeSpan.FromMilliseconds(400), () => _ = Views.LockPage.ShowIfNeededAsync(coldStart: true));
        // Əvvəlki açılışda tətbiq xəta ilə bağlanıbsa — mətnini göstər (kopyalayıb göndərmək üçün)
        var crash = Services.CrashLog.TakeLast();
        if (crash == null) return;
        Dispatcher.DispatchDelayed(TimeSpan.FromSeconds(1.5), async () =>
        {
            try
            {
                var shortText = crash.Length > 900 ? crash[..900] + "…" : crash;
                var copy = await _shell.DisplayAlertAsync(Localization.Lang.T("crash_title"),
                    shortText + "\n\n" + Localization.Lang.T("crash_body"), Localization.Lang.T("common_copy"), Localization.Lang.T("common_close"));
                if (copy) await Clipboard.Default.SetTextAsync(crash);
            }
            catch { }
        });
    }

    /// <summary>Daxil olubsa: push tokenini göndər, cihazda saxlanmış izləmə kodlarını hesaba bağla.</summary>
    private static async Task AfterLoginAsync()
    {
        try
        {
            var services = IPlatformApplication.Current!.Services;
            if (!services.GetRequiredService<Services.AuthService>().IsLoggedIn) return;
            Services.PushRegistration.Start();
            await Services.PushRegistration.SendAsync();
            var codes = services.GetRequiredService<Services.BookingService>().Codes;
            if (codes.Count > 0) await services.GetRequiredService<Services.CareClient>().ClaimReservationsAsync(codes);
        }
        catch (Exception ex) { Services.CrashLog.Write(ex, "AfterLogin"); }
    }
}
