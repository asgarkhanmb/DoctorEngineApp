using Android.App;
using Firebase.Messaging;

namespace DoctorEngineAndroid.Platforms.Android;

/// <summary>
/// Firebase push: tətbiq bağlı / arxa planda olanda bildirişi sistem özü göstərir (toxunanda MainActivity data ilə açılır);
/// tətbiq açıq olanda buraya gəlir — öz bildirişimizlə göstəririk (və nişanı yeniləyirik).
/// </summary>
[Service(Exported = false)]
[IntentFilter(["com.google.firebase.MESSAGING_EVENT"])]
public class PushService : FirebaseMessagingService
{
    public override void OnNewToken(string token)
    {
        base.OnNewToken(token);
        Services.PushRegistration.OnToken("android", token);
    }

    public override void OnMessageReceived(RemoteMessage message)
    {
        base.OnMessageReceived(message);
        try
        {
            var data = message.Data;
            string? Get(string k) => data != null && data.TryGetValue(k, out var v) ? v : null;
            var title = message.GetNotification()?.Title ?? "DoctorEngine";
            var body = message.GetNotification()?.Body ?? "";
            var route = Services.AppNavigator.RouteFromData(Get);
            var id = int.TryParse(Get("nid") ?? Get("id"), out var n) ? n : Environment.TickCount;

            // Çat açıqdırsa və həmin yazışmadır — çat özü göstərir
            if (Get("type") == "chat" && App.IsInForeground && Shell.Current?.CurrentState?.Location?.OriginalString.Contains("chat") == true) return;

            Services.LocalNotifier.Show(id, title, body, route, channel: Get("type") == "chat" ? "de_chat" : null);
            MainThread.BeginInvokeOnMainThread(() =>
                _ = IPlatformApplication.Current?.Services.GetService<ViewModels.NotificationsViewModel>()?.RefreshCountAsync());
        }
        catch (Exception ex) { Services.CrashLog.Write(ex, "Push.Received"); }
    }
}
