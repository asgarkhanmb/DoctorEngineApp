using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class ProfilePage : ContentPage
{
    private readonly ProfileViewModel _vm;
    private bool _revealed;

    public ProfilePage(ProfileViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile");   // Instagram kimi alt menyu (ikonlar)
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        BindingContext = _vm = vm;
    }

    protected override async void OnAppearing()
    {
        base.OnAppearing();
        Motion.Enter(this);   // tab dəyişəndə məzmun yumşaq daxil olur
        if (!_revealed) { _revealed = true; Motion.RevealSections(this); }
        try { await _vm.AppearingAsync(); } catch (Exception ex) { Services.CrashLog.Write(ex, "ProfilePage"); }
    }

    private void OnChatClicked(object? sender, EventArgs e) => Go("//chat");
    private void OnBookingClicked(object? sender, EventArgs e) => Go("booking");
    private void OnAiClicked(object? sender, EventArgs e) => Go("ai");
    private void OnEditProfileClicked(object? sender, EventArgs e) => Go("profile-edit");
    private void OnAdminClicked(object? sender, EventArgs e) => Go("admin");
    private void OnGarageClicked(object? sender, EventArgs e) => Go("garage");
    private void OnRepairsClicked(object? sender, EventArgs e) => Go("repairs");
    private void OnWarrantiesClicked(object? sender, EventArgs e) => Go("warranties");
    private void OnContactClicked(object? sender, EventArgs e) => Go("contact");
    private void OnReviewsClicked(object? sender, EventArgs e) => Go("reviews");

    private static async void Go(string route)
    {
        try { await Shell.Current.GoToAsync(route); }
        catch (Exception ex) { Services.CrashLog.Write(ex, "Profile→" + route); }
    }
}
