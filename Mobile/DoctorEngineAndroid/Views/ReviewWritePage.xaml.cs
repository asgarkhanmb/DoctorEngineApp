using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class ReviewWritePage : ContentPage
{
    private readonly ReviewWriteViewModel _vm;

    public ReviewWritePage(ReviewWriteViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile", floating: false);
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        // Forma — OnAppearing-də yükləmirik (şəkil / tarix seçicidən qayıdanda yazılanlar silinməsin)
        BindingContext = _vm = vm;
        Motion.RevealSections(this);
        // Ulduzlar seçilmiş reytinqə qədər dolur
        vm.PropertyChanged += (_, e) => { if (e.PropertyName == nameof(ReviewWriteViewModel.Rating)) PaintStars(); };
        Stars.ChildAdded += (_, _) => PaintStars();
    }

    private void PaintStars()
    {
        var i = 0;
        foreach (var child in Stars.Children.OfType<Label>())
        {
            i++;
            child.TextColor = i <= _vm.Rating ? Color.FromArgb("#F59E0B") : Color.FromArgb("#D5DBE5");
            if (i == _vm.Rating) _ = child.ScaleToAsync(1.18, 90).ContinueWith(_ => MainThread.BeginInvokeOnMainThread(() => _ = child.ScaleToAsync(1, 120)));
        }
    }
}
