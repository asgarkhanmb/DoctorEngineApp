namespace DoctorEngineAndroid.Services;

/// <summary>
/// Telefonun bildiriş panelinə (Android / iOS) / Windows bildiriş mərkəzinə bildiriş göstərir.
/// Push (Firebase / APNs) qurulubsa bildirişlər serverdən dərhal gəlir (Platforms/Android/PushService, iOS AppDelegate);
/// qurulmayıbsa tətbiq serveri özü yoxlayır (açıqdırsa — 30 saniyədən bir, bağlıdırsa Android-də WorkManager ilə
/// ~15 dəqiqədən bir, iOS-da BGAppRefreshTask ilə) və yeniləri burada göstərir.
/// Bildirişə toxunanda tətbiq açılır və <see cref="AppNavigator"/> həmin yeri açır (video, təmir, zəmanət, çat...).
/// </summary>
public static class LocalNotifier
{
    /// <summary>Açılacaq ünvan (doctorengine://...) — Android intent extra / iOS userInfo açarı.</summary>
    public const string ExtraRoute = "de_route";

    /// <summary>Bildirişə toxunulub — ünvanı aç. Android (MainActivity) və iOS (AppDelegate) çağırır.</summary>
    public static void OpenRoute(string? route)
    {
        if (string.IsNullOrEmpty(route)) return;
        AppNavigator.Open(route);
    }

#if ANDROID
    private const string ChannelId = "de_social";
    private const string ChatChannelId = "de_chat";
#endif

    /// <summary>Android 13+ / iOS — bildiriş icazəsi (bir dəfə soruşulur).</summary>
    public static async Task RequestPermissionAsync()
    {
#if ANDROID
        try
        {
            if (OperatingSystem.IsAndroidVersionAtLeast(33) &&
                await Permissions.CheckStatusAsync<Permissions.PostNotifications>() != PermissionStatus.Granted)
                await Permissions.RequestAsync<Permissions.PostNotifications>();
        }
        catch (Exception ex) { CrashLog.Write(ex, "Notify.Permission"); }
#elif IOS
        try
        {
            var center = UserNotifications.UNUserNotificationCenter.Current;
            var settings = await center.GetNotificationSettingsAsync();
            if (settings.AuthorizationStatus == UserNotifications.UNAuthorizationStatus.NotDetermined)
                await center.RequestAuthorizationAsync(UserNotifications.UNAuthorizationOptions.Alert
                    | UserNotifications.UNAuthorizationOptions.Sound | UserNotifications.UNAuthorizationOptions.Badge);
        }
        catch (Exception ex) { CrashLog.Write(ex, "Notify.Permission"); }
#else
        await Task.CompletedTask;
#endif
    }

    /// <param name="route">Toxunanda açılacaq ünvan (<see cref="AppNavigator.RouteFor"/>).</param>
    /// <param name="channel">Android kanalı: null — bildirişlər, "de_chat" — çat mesajları.</param>
    public static void Show(int id, string title, string body, string? route, string? channel = null)
    {
        try
        {
#if ANDROID
            ShowAndroid(id, title, body, route, channel == ChatChannelId ? ChatChannelId : ChannelId);
#elif IOS
            ShowIos(id, title, body, route);
#elif WINDOWS
            ShowWindows(title, body);
#endif
        }
        catch (Exception ex) { CrashLog.Write(ex, "Notify.Show"); }
    }

#if IOS
    private static void ShowIos(int id, string title, string body, string? route)
    {
        var content = new UserNotifications.UNMutableNotificationContent
        {
            Title = title,
            Body = body,
            Sound = UserNotifications.UNNotificationSound.Default
        };
        if (!string.IsNullOrEmpty(route))
            content.UserInfo = Foundation.NSDictionary.FromObjectAndKey(new Foundation.NSString(route), new Foundation.NSString(ExtraRoute));
        // trigger = null → dərhal göstərilir
        var request = UserNotifications.UNNotificationRequest.FromIdentifier("de_" + id, content, null);
        UserNotifications.UNUserNotificationCenter.Current.AddNotificationRequest(request, err =>
        {
            if (err != null) CrashLog.Write(new Exception(err.LocalizedDescription), "Notify.Show.iOS");
        });
    }
#endif

#if ANDROID
    /// <summary>Kanallar (Android 8+): bildirişlər və çat ayrıca — istifadəçi səsini ayrı tənzimləyə bilsin.</summary>
    public static void EnsureChannels()
    {
        if (!OperatingSystem.IsAndroidVersionAtLeast(26)) return;
        var context = global::Android.App.Application.Context;
        var system = (global::Android.App.NotificationManager)context.GetSystemService(global::Android.Content.Context.NotificationService)!;
        if (system.GetNotificationChannel(ChannelId) == null)
            system.CreateNotificationChannel(new global::Android.App.NotificationChannel(ChannelId,
                Localization.Lang.T("notif_title"), global::Android.App.NotificationImportance.High)
            {
                Description = Localization.Lang.T("notif_channel_desc")
            });
        if (system.GetNotificationChannel(ChatChannelId) == null)
            system.CreateNotificationChannel(new global::Android.App.NotificationChannel(ChatChannelId,
                Localization.Lang.T("tab_chat"), global::Android.App.NotificationImportance.High)
            {
                Description = Localization.Lang.T("notif_channel_chat")
            });
    }

    private static void ShowAndroid(int id, string title, string body, string? route, string channel)
    {
        var context = global::Android.App.Application.Context;
        var manager = AndroidX.Core.App.NotificationManagerCompat.From(context)!;
        if (!manager.AreNotificationsEnabled()) return;
        EnsureChannels();

        var intent = new global::Android.Content.Intent(context, typeof(MainActivity));
        intent.SetFlags(global::Android.Content.ActivityFlags.SingleTop | global::Android.Content.ActivityFlags.ClearTop);
        if (!string.IsNullOrEmpty(route)) intent.PutExtra(ExtraRoute, route);
        var pending = global::Android.App.PendingIntent.GetActivity(context, id, intent,
            global::Android.App.PendingIntentFlags.UpdateCurrent | global::Android.App.PendingIntentFlags.Immutable);

        var notification = new AndroidX.Core.App.NotificationCompat.Builder(context, channel)
            .SetSmallIcon(global::Android.Resource.Drawable.StatNotifyChat)!
            .SetContentTitle(title)!
            .SetContentText(body)!
            .SetStyle(new AndroidX.Core.App.NotificationCompat.BigTextStyle().BigText(body))!
            .SetColor(unchecked((int)0xFFD81324))!
            .SetAutoCancel(true)!
            .SetPriority(AndroidX.Core.App.NotificationCompat.PriorityHigh)!
            .SetContentIntent(pending)!
            .Build();
        manager.Notify(id, notification);
    }
#endif

#if WINDOWS
    private static bool _registered;

    private static void ShowWindows(string title, string body)
    {
        if (!_registered)
        {
            Microsoft.Windows.AppNotifications.AppNotificationManager.Default.Register();
            _registered = true;
        }
        var toast = new Microsoft.Windows.AppNotifications.Builder.AppNotificationBuilder()
            .AddText(title)
            .AddText(body)
            .BuildNotification();
        Microsoft.Windows.AppNotifications.AppNotificationManager.Default.Show(toast);
    }
#endif
}
