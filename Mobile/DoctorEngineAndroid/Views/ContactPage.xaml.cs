using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class ContactPage : ContentPage
{
    private readonly ContactViewModel _vm;

    public ContactPage(ContactViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("home", floating: false);   // alt menyu bütün səhifələrdə (aid olduğu bölmə seçilmiş görünür)
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        BindingContext = _vm = vm;
        Motion.RevealSections(this);
    }

    /// <summary>Hər göstərilişdə yenilənir (alt səhifədən qayıdanda siyahı təzələnsin).</summary>
    protected override async void OnAppearing()
    {
        base.OnAppearing();
        try { await _vm.LoadAsync(); } catch (Exception ex) { Services.CrashLog.Write(ex, "ContactPage"); }
    }
}
