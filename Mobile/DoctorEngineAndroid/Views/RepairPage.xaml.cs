using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class RepairPage : ContentPage
{
    private readonly RepairViewModel _vm;

    public RepairPage(RepairViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile", floating: false);
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        BindingContext = _vm = vm;
        Motion.RevealSections(this);
    }

    /// <summary>Açılanda yüklənir və canlı izləmə (SignalR) qoşulur; bağlananda ayrılır.</summary>
    protected override async void OnAppearing()
    {
        base.OnAppearing();
        try { await _vm.LoadAsync(); } catch (Exception ex) { Services.CrashLog.Write(ex, "RepairPage"); }
    }

    protected override async void OnDisappearing()
    {
        base.OnDisappearing();
        // Şəkilə baxmaq üçün açılan səhifə bu səhifənin üstündədir — onda bağlantını saxla
        if (Navigation.NavigationStack.LastOrDefault() is PhotoPage) return;
        try { await _vm.DisconnectAsync(); } catch { }
    }
}
