using DoctorEngineAndroid.Localization;
using DoctorEngineAndroid.Services;
using Microsoft.Maui.Controls.Shapes;

namespace DoctorEngineAndroid.Views;

/// <summary>
/// Biometrik kilid ekranı: tətbiq açılanda / uzun müddət arxa planda qalıb qayıdanda göstərilir.
/// Açılan kimi barmaq izi / Face ID soruşulur; alınmasa "Kilidi aç" düyməsi və ya "Çıxış et".
/// </summary>
public class LockPage : ContentPage
{
    private static bool _showing;
    private bool _busy;

    public LockPage()
    {
        Shell.SetNavBarIsVisible(this, false);
        Background = (Brush)Application.Current!.Resources["HeaderGradient"];

        var icon = new Border
        {
            WidthRequest = 96, HeightRequest = 96, StrokeShape = new Ellipse(), StrokeThickness = 0,
            Background = (Brush)Application.Current.Resources["PrimaryGradient"], Padding = 24,
            HorizontalOptions = LayoutOptions.Center,
            Content = new Image { Source = "ic_fingerprint_w.png" }
        };
        var unlock = new Button
        {
            Text = Lang.T("bio_unlock"), BackgroundColor = Colors.White, TextColor = (Color)Application.Current.Resources["Navy"],
            FontFamily = "BarlowBold", CornerRadius = 14, HeightRequest = 52, Margin = new Thickness(0, 12, 0, 0)
        };
        unlock.Clicked += async (_, _) => await TryUnlockAsync();
        var logout = new Button
        {
            Text = Lang.T("profile_logout"), BackgroundColor = Colors.Transparent, TextColor = Color.FromArgb("#CCFFFFFF"), FontFamily = "BarlowSemiBold"
        };
        logout.Clicked += async (_, _) =>
        {
            BiometricLock.IsEnabled = false;
            await IPlatformApplication.Current!.Services.GetRequiredService<AuthService>().LogoutAsync();
            await CloseAsync();
        };

        Content = new VerticalStackLayout
        {
            VerticalOptions = LayoutOptions.Center, Padding = new Thickness(32), Spacing = 14,
            Children =
            {
                icon,
                new Label { Text = "DoctorEngine", TextColor = Colors.White, FontFamily = "BarlowBold", FontSize = 26, HorizontalTextAlignment = TextAlignment.Center },
                new Label { Text = Lang.T("bio_locked", BiometricLock.Name), TextColor = Color.FromArgb("#CCFFFFFF"), FontSize = 15, HorizontalTextAlignment = TextAlignment.Center },
                unlock, logout
            }
        };
    }

    /// <summary>Kilid lazımdırsa göstərir (bir dəfə — üst-üstə açılmır).</summary>
    public static async Task ShowIfNeededAsync(bool coldStart)
    {
        if (_showing || !BiometricLock.ShouldLock(coldStart)) return;
        var auth = IPlatformApplication.Current?.Services.GetService<AuthService>();
        if (auth?.IsLoggedIn != true) return;
        for (var i = 0; i < 20 && Shell.Current == null; i++) await Task.Delay(100);
        if (Shell.Current == null) return;
        _showing = true;
        await Shell.Current.Navigation.PushModalAsync(new LockPage(), false);
    }

    protected override async void OnAppearing()
    {
        base.OnAppearing();
        await Task.Delay(250);   // pəncərə tam açılsın (Android BiometricPrompt fragment tələb edir)
        await TryUnlockAsync();
    }

    // Geri düyməsi kilidi keçməsin
    protected override bool OnBackButtonPressed() => true;

    private async Task TryUnlockAsync()
    {
        if (_busy) return;
        _busy = true;
        try
        {
            if (await BiometricLock.AuthenticateAsync()) await CloseAsync();
        }
        finally { _busy = false; }
    }

    private async Task CloseAsync()
    {
        _showing = false;
        try { await Navigation.PopModalAsync(true); } catch { }
    }
}
