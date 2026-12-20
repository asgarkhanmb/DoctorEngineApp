using DoctorEngineAndroid.ViewModels;
using Microsoft.Maui.Controls.Shapes;

namespace DoctorEngineAndroid.Views;

/// <summary>
/// Təmir mərhələləri: Qəbul → Diaqnostika → Təmirdə → Hazırdır. Keçilmiş addımlar qırmızı dairə və xətt,
/// cari addım böyük, ağ haşiyəli və yumşaq "nəfəs alır", qalanları boz.
/// Hər sütunda xətt iki yarıdan ibarətdir (sol yarı — əvvəlki addımdan, sağ yarı — növbətiyə), dairə üstdədir.
/// </summary>
public class StageStepper : ContentView
{
    public static readonly BindableProperty StepsProperty = BindableProperty.Create(
        nameof(Steps), typeof(IReadOnlyList<StageStep>), typeof(StageStepper), null,
        propertyChanged: (b, _, _) => ((StageStepper)b).Build());

    public static readonly BindableProperty CompactProperty = BindableProperty.Create(
        nameof(Compact), typeof(bool), typeof(StageStepper), false, propertyChanged: (b, _, _) => ((StageStepper)b).Build());

    public IReadOnlyList<StageStep>? Steps { get => (IReadOnlyList<StageStep>?)GetValue(StepsProperty); set => SetValue(StepsProperty, value); }

    /// <summary>Siyahıdakı kart üçün kiçik ölçü (animasiyasız).</summary>
    public bool Compact { get => (bool)GetValue(CompactProperty); set => SetValue(CompactProperty, value); }

    private void Build()
    {
        var steps = Steps;
        if (steps == null || steps.Count == 0) { Content = null; return; }

        var res = Application.Current!.Resources;
        var dark = Application.Current.RequestedTheme == AppTheme.Dark;
        var primary = (Color)res["Primary"];
        var grey = dark ? Color.FromArgb("#2A3550") : Color.FromArgb("#E3E8F0");
        var size = Compact ? 30.0 : 40.0;

        var grid = new Grid { RowSpacing = 6, RowDefinitions = { new(GridLength.Auto), new(GridLength.Auto) } };
        for (var i = 0; i < steps.Count; i++) grid.ColumnDefinitions.Add(new ColumnDefinition(GridLength.Star));

        for (var i = 0; i < steps.Count; i++)
        {
            var s = steps[i];

            var line = new Grid { ColumnDefinitions = { new(GridLength.Star), new(GridLength.Star) }, VerticalOptions = LayoutOptions.Center };
            if (i > 0) line.Add(new BoxView { HeightRequest = 3, Color = s.Done ? primary : grey }, 0, 0);
            if (i < steps.Count - 1) line.Add(new BoxView { HeightRequest = 3, Color = steps[i + 1].Done ? primary : grey }, 1, 0);
            grid.Add(line, i, 0);

            var d = s.IsCurrent ? size + 6 : size;
            var circle = new Border
            {
                WidthRequest = d, HeightRequest = d,
                StrokeShape = new Ellipse(),
                StrokeThickness = s.IsCurrent ? 3 : 0,
                Stroke = dark ? Color.FromArgb("#121A2E") : Colors.White,
                BackgroundColor = s.Done ? primary : grey,
                Padding = Compact ? 7 : 10,
                HorizontalOptions = LayoutOptions.Center,
                VerticalOptions = LayoutOptions.Center,
                Content = new Image { Source = s.Icon },
                Shadow = s.IsCurrent ? new Shadow { Brush = primary, Radius = 14, Opacity = 0.45f, Offset = new Point(0, 3) } : null!
            };
            grid.Add(circle, i, 0);
            if (s.IsCurrent && !Compact) Pulse(circle);

            grid.Add(new Label
            {
                Text = s.Label,
                FontSize = Compact ? 10.5 : 12,
                FontFamily = s.IsCurrent ? "BarlowBold" : "BarlowSemiBold",
                TextColor = s.Done ? (dark ? Colors.White : (Color)res["Navy"]) : Color.FromArgb(dark ? "#9AA3B5" : "#7A8394"),   // "Muted" açarı həm rəng, həm stildir — birbaşa rəng
                HorizontalTextAlignment = TextAlignment.Center,
                LineBreakMode = LineBreakMode.TailTruncation,
                MaxLines = 1
            }, i, 1);
        }
        Content = grid;
    }

    private static void Pulse(View v)
    {
        var a = new Animation
        {
            { 0, 0.5, new Animation(x => v.Scale = x, 1, 1.08, Easing.SinInOut) },
            { 0.5, 1, new Animation(x => v.Scale = x, 1.08, 1, Easing.SinInOut) }
        };
        a.Commit(v, "dePulse", length: 1400, repeat: () => v.Handler != null);
    }
}
