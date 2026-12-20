using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class WarrantyCardPage : ContentPage
{
    private readonly WarrantyCardViewModel _vm;

    public WarrantyCardPage(WarrantyCardViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile", floating: false);   // alt menyu bütün səhifələrdə (aid olduğu bölmə seçilmiş görünür)
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        BindingContext = _vm = vm;
        Motion.RevealSections(this);
    }

    /// <summary>Hər göstərilişdə yenilənir (alt səhifədən qayıdanda siyahı təzələnsin).</summary>
    protected override async void OnAppearing()
    {
        base.OnAppearing();
        try { await _vm.LoadAsync(); } catch (Exception ex) { Services.CrashLog.Write(ex, "WarrantyCardPage"); }
    }
}
