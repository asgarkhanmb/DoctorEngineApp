using AVFoundation;
using Foundation;
using UIKit;
using UserNotifications;

namespace DoctorEngineIOS;

[Register("AppDelegate")]
public class AppDelegate : MauiUIApplicationDelegate
{
	protected override MauiApp CreateMauiApp() => MauiProgram.CreateMauiApp();

	public override bool FinishedLaunching(UIApplication application, NSDictionary? launchOptions)
	{
		// Videolar (Reels) telefon səssiz rejimdə olanda da səsli oynasın. Səs yazanda Plugin.Maui.Audio
		// kateqoriyanı özü PlayAndRecord-a dəyişir.
		try { AVAudioSession.SharedInstance().SetCategory(AVAudioSessionCategory.Playback); } catch { }

		// Bildirişə toxunanda həmin yer (video, təmir, zəmanət, çat...) açılsın
		UNUserNotificationCenter.Current.Delegate = new NotificationDelegate();

		// Arxa planda bildiriş yoxlaması — açılış bitməzdən əvvəl qeydiyyat olmalıdır
		Platforms.iOS.NotificationsRefresh.Register();

		return base.FinishedLaunching(application, launchOptions);
	}

	public override void DidEnterBackground(UIApplication application)
	{
		base.DidEnterBackground(application);
		Platforms.iOS.NotificationsRefresh.Schedule();
	}

	// ================= APNs (dərhal push) =================

	/// <summary>APNs tokeni (hex) → serverə (api/v1/devices, platform "ios").</summary>
	[Export("application:didRegisterForRemoteNotificationsWithDeviceToken:")]
	public void RegisteredForRemoteNotifications(UIApplication application, NSData deviceToken)
	{
		var token = Convert.ToHexString(deviceToken.ToArray()).ToLowerInvariant();
		global::DoctorEngineIOS.Services.PushRegistration.OnToken("ios", token);
	}

	[Export("application:didFailToRegisterForRemoteNotificationsWithError:")]
	public void FailedToRegisterForRemoteNotifications(UIApplication application, NSError error) =>
		global::DoctorEngineIOS.Services.CrashLog.Write(new Exception(error.LocalizedDescription), "APNs.Register");

	// ================= Linklər (doctorengine://..., https://doctorengine.az/...) =================
	// Səhnə (scene) əsaslı tətbiqdə linklər SceneDelegate-ə gəlir; köhnə yol üçün burada da.

	public override bool OpenUrl(UIApplication application, NSUrl url, NSDictionary options)
	{
		global::DoctorEngineIOS.Services.LocalNotifier.OpenRoute(url.AbsoluteString);
		return true;
	}

	private sealed class NotificationDelegate : UNUserNotificationCenterDelegate
	{
		// Tətbiq ekrandadırsa da bildiriş banner kimi görünsün
		public override void WillPresentNotification(UNUserNotificationCenter center, UNNotification notification,
			Action<UNNotificationPresentationOptions> completionHandler)
		{
			MainThread.BeginInvokeOnMainThread(() =>
				_ = IPlatformApplication.Current?.Services.GetService<global::DoctorEngineIOS.ViewModels.NotificationsViewModel>()?.RefreshCountAsync());
			completionHandler(UNNotificationPresentationOptions.Banner | UNNotificationPresentationOptions.List
				| UNNotificationPresentationOptions.Sound);
		}

		public override void DidReceiveNotificationResponse(UNUserNotificationCenter center, UNNotificationResponse response,
			Action completionHandler)
		{
			try
			{
				var info = response.Notification.Request.Content.UserInfo;
				string? Get(string key) => info?[key]?.ToString();
				// Öz (lokal) bildirişimiz: de_route; APNs push: type / ref / code / reel ...
				var route = Get(global::DoctorEngineIOS.Services.LocalNotifier.ExtraRoute)
				            ?? global::DoctorEngineIOS.Services.AppNavigator.RouteFromData(Get);
				global::DoctorEngineIOS.Services.LocalNotifier.OpenRoute(route);
			}
			catch (Exception ex) { global::DoctorEngineIOS.Services.CrashLog.Write(ex, "iOS.NotificationTap"); }
			completionHandler();
		}
	}
}
