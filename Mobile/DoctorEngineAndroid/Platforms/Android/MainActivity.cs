using Android.App;
using Android.Content;
using Android.Content.PM;
using Android.OS;

namespace DoctorEngineAndroid;

[Activity(Theme = "@style/Maui.SplashTheme", MainLauncher = true, LaunchMode = LaunchMode.SingleTop, ConfigurationChanges = ConfigChanges.ScreenSize | ConfigChanges.Orientation | ConfigChanges.UiMode | ConfigChanges.ScreenLayout | ConfigChanges.SmallestScreenSize | ConfigChanges.Density)]
// Paylaşılan linklər birbaşa tətbiqdə açılır: doctorengine://reel/5 və https://doctorengine.az/reel/?id=5 (+ /track, /warranty).
// https linklərinin brauzer əvəzinə avtomatik tətbiqdə açılması üçün saytda /.well-known/assetlinks.json olmalıdır
// (Server/Front/.well-known/assetlinks.json — imza açarının SHA-256 barmaq izi ilə).
[IntentFilter([Intent.ActionView], Categories = [Intent.CategoryDefault, Intent.CategoryBrowsable], DataScheme = "doctorengine")]
[IntentFilter([Intent.ActionView], Categories = [Intent.CategoryDefault, Intent.CategoryBrowsable], AutoVerify = true,
    DataSchemes = ["https"], DataHosts = ["doctorengine.az", "www.doctorengine.az"], DataPathPrefixes = ["/reel", "/track", "/warranty"])]
public class MainActivity : MauiAppCompatActivity
{
    protected override void OnCreate(Bundle? savedInstanceState)
    {
        base.OnCreate(savedInstanceState);
        HandleIntent(Intent);
    }

    protected override void OnNewIntent(Intent? intent)
    {
        base.OnNewIntent(intent);
        HandleIntent(intent);
    }

    /// <summary>Bildiriş (öz bildirişimiz və ya Firebase-in sistem bildirişi) və ya link ilə açılıb — həmin yeri aç.</summary>
    private static void HandleIntent(Intent? intent)
    {
        if (intent == null) return;
        string? route = null;

        // 1. Öz bildirişimiz
        if (intent.HasExtra(Services.LocalNotifier.ExtraRoute))
        {
            route = intent.GetStringExtra(Services.LocalNotifier.ExtraRoute);
            intent.RemoveExtra(Services.LocalNotifier.ExtraRoute);
        }
        // 2. Firebase sistem bildirişi (tətbiq bağlı idi): data açarları extras-dadır
        else if (intent.Extras?.ContainsKey("type") == true && intent.Extras.ContainsKey("google.message_id"))
        {
            var extras = intent.Extras;
            route = Services.AppNavigator.RouteFromData(k => extras.GetString(k));
            intent.RemoveExtra("type");
        }
        // 3. Link (deep link)
        else if (intent.Action == Intent.ActionView && intent.DataString is { Length: > 0 } link)
        {
            route = link;
            intent.SetData(null);
        }

        if (!string.IsNullOrEmpty(route)) Services.LocalNotifier.OpenRoute(route);
    }
}
