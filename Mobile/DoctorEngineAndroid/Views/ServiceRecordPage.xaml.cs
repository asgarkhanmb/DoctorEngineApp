using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class ServiceRecordPage : ContentPage
{
    private readonly ServiceRecordViewModel _vm;

    public ServiceRecordPage(ServiceRecordViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile", floating: false);
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        // Forma — OnAppearing-də yükləmirik (şəkil / tarix seçicidən qayıdanda yazılanlar silinməsin)
        BindingContext = _vm = vm;
        Motion.RevealSections(this);
    }
}
