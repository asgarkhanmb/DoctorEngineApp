using BackgroundTasks;
using DoctorEngineIOS.ViewModels;
using Foundation;

namespace DoctorEngineIOS.Platforms.iOS;

/// <summary>
/// iOS-da Android WorkManager-in qarşılığı: tətbiq arxa plandadırsa (və ya iOS onu fonda oyadırsa) yeni bildirişləri
/// yoxlayıb telefonun bildiriş panelinə çıxarır. Nə vaxt işləyəcəyini iOS özü seçir (ən tezi ~15 dəqiqə; telefonun
/// istifadəsinə görə daha gec ola bilər). Ani bildiriş üçün APNs (Apple push) lazımdır.
/// Identifikator Info.plist → BGTaskSchedulerPermittedIdentifiers-də də yazılıb.
/// </summary>
public static class NotificationsRefresh
{
    public const string TaskId = "az.doctorengine.app.notifications";

    /// <summary>AppDelegate.FinishedLaunching-də (açılış bitməzdən əvvəl) bir dəfə çağırılmalıdır.</summary>
    public static void Register()
    {
        try
        {
            BGTaskScheduler.Shared.Register(TaskId, null, task =>
            {
                Schedule();   // növbəti yoxlamanı da planlaşdır
                var cts = new CancellationTokenSource();
                task.ExpirationHandler = () => cts.Cancel();
                _ = Task.Run(async () =>
                {
                    var ok = true;
                    try
                    {
                        var vm = IPlatformApplication.Current?.Services.GetService<NotificationsViewModel>();
                        if (vm != null && !App.IsInForeground)
                            await vm.ShowNewInPanelAsync(show: true).WaitAsync(TimeSpan.FromSeconds(25), cts.Token);
                    }
                    catch (Exception ex) { ok = false; Services.CrashLog.Write(ex, "NotificationsRefresh"); }
                    task.SetTaskCompleted(ok);
                });
            });
        }
        catch (Exception ex) { Services.CrashLog.Write(ex, "NotificationsRefresh.Register"); }
    }

    /// <summary>Tətbiq arxa plana keçəndə çağırılır (təkrar çağırılsa əvvəlki sorğu əvəz olunur).</summary>
    public static void Schedule()
    {
        try
        {
            var request = new BGAppRefreshTaskRequest(TaskId)
            {
                EarliestBeginDate = NSDate.FromTimeIntervalSinceNow(15 * 60)
            };
#pragma warning disable CA1422 // iOS 27+ üçün yeni overload var; bu isə işləməyə davam edir
            BGTaskScheduler.Shared.Submit(request, out var error);
#pragma warning restore CA1422
            // Simulyatorda BGTaskScheduler dəstəklənmir (Unavailable) — bu normaldır
            if (error != null && error.Code != (nint)(long)BGTaskSchedulerErrorCode.Unavailable)
                Services.CrashLog.Write(new Exception(error.LocalizedDescription), "NotificationsRefresh.Schedule");
        }
        catch (Exception ex) { Services.CrashLog.Write(ex, "NotificationsRefresh.Schedule"); }
    }
}
