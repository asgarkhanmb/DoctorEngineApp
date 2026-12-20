using Microsoft.Maui.Controls.Shapes;

namespace DoctorEngineAndroid.Views;

/// <summary>Şəkli tam ekranda göstərir (təmir mərhələsinin şəkilləri). İki barmaqla böyütmək olur.</summary>
public class PhotoPage : ContentPage, IQueryAttributable
{
    private readonly Image _image = new() { Aspect = Aspect.AspectFit };

    public PhotoPage()
    {
        Shell.SetNavBarIsVisible(this, false);
        Shell.SetTabBarIsVisible(this, false);
        BackgroundColor = Colors.Black;

        var close = new Border
        {
            WidthRequest = 42, HeightRequest = 42, StrokeShape = new Ellipse(), StrokeThickness = 0,
            BackgroundColor = Color.FromArgb("#59FFFFFF"), Padding = 11,
            HorizontalOptions = LayoutOptions.End, VerticalOptions = LayoutOptions.Start, Margin = new Thickness(0, 14, 14, 0),
            Content = new Image { Source = "ic_close_w.png" }
        };
        close.GestureRecognizers.Add(new TapGestureRecognizer { Command = new Command(async () => await Shell.Current.GoToAsync("..")) });

        // Böyütmə (pinch) və sürüşdürmə
        double start = 1, current = 1, x = 0, y = 0;
        var pinch = new PinchGestureRecognizer();
        pinch.PinchUpdated += (_, e) =>
        {
            if (e.Status == GestureStatus.Started) start = current;
            if (e.Status == GestureStatus.Running) _image.Scale = current = Math.Clamp(start * e.Scale, 1, 4);
            if (e.Status == GestureStatus.Completed && current <= 1.02) { _image.TranslationX = _image.TranslationY = x = y = 0; }
        };
        var pan = new PanGestureRecognizer();
        pan.PanUpdated += (_, e) =>
        {
            if (current <= 1) return;
            if (e.StatusType == GestureStatus.Running) { _image.TranslationX = x + e.TotalX; _image.TranslationY = y + e.TotalY; }
            if (e.StatusType == GestureStatus.Completed) { x = _image.TranslationX; y = _image.TranslationY; }
        };
        var doubleTap = new TapGestureRecognizer { NumberOfTapsRequired = 2 };
        doubleTap.Tapped += async (_, _) =>
        {
            current = current > 1 ? 1 : 2.2;
            if (current == 1) { await _image.TranslateToAsync(0, 0, 150); x = y = 0; }
            await _image.ScaleToAsync(current, 180, Easing.CubicOut);
        };
        var layer = new Grid { BackgroundColor = Colors.Transparent };
        layer.GestureRecognizers.Add(pinch);
        layer.GestureRecognizers.Add(pan);
        layer.GestureRecognizers.Add(doubleTap);

        Content = new Grid { Children = { _image, layer, close } };
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("url", out var u) && u is string url) _image.Source = url;
    }
}
