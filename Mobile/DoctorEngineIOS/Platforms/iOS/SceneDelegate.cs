using Foundation;
using UIKit;

namespace DoctorEngineIOS;

/// <summary>
/// Səhnə: paylaşılan linklər burada açılır —
///  doctorengine://reel/5 (URL scheme, Info.plist CFBundleURLTypes) və
///  https://doctorengine.az/reel/?id=5 (Universal Link, Entitlements.plist → applinks).
/// </summary>
[Register("SceneDelegate")]
public class SceneDelegate : MauiUISceneDelegate
{
	public override void WillConnect(UIScene scene, UISceneSession session, UISceneConnectionOptions connectionOptions)
	{
		base.WillConnect(scene, session, connectionOptions);
		// Tətbiq bağlı ikən linklə açılıb
		foreach (var ctx in connectionOptions.UrlContexts)
			Services.LocalNotifier.OpenRoute(ctx.Url.AbsoluteString);
		foreach (var activity in connectionOptions.UserActivities)
			if (activity.ActivityType == NSUserActivityType.BrowsingWeb && activity.WebPageUrl != null)
				Services.LocalNotifier.OpenRoute(activity.WebPageUrl.AbsoluteString);
	}

	[Export("scene:openURLContexts:")]
	public new void OpenUrlContexts(UIScene scene, NSSet<UIOpenUrlContext> urlContexts)
	{
		foreach (var ctx in urlContexts)
			Services.LocalNotifier.OpenRoute(ctx.Url.AbsoluteString);
	}

	[Export("scene:continueUserActivity:")]
	public new void ContinueUserActivity(UIScene scene, NSUserActivity userActivity)
	{
		if (userActivity.ActivityType == NSUserActivityType.BrowsingWeb && userActivity.WebPageUrl != null)
			Services.LocalNotifier.OpenRoute(userActivity.WebPageUrl.AbsoluteString);
	}
}
