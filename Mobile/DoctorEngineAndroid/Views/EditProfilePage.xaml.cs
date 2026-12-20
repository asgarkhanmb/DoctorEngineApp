using DoctorEngineAndroid.ViewModels;

namespace DoctorEngineAndroid.Views;

public partial class EditProfilePage : ContentPage
{
    public EditProfilePage(EditProfileViewModel vm)
    {
        InitializeComponent();
        this.UseBottomNav("profile", floating: false);   // alt menyu bütün səhifələrdə (aid olduğu bölmə seçilmiş görünür)
        this.CenterOnWideScreens();
        this.UseHeaderStatusBar();
        BindingContext = vm;
        // Səhifə hər açılışda yenidir (Transient). OnAppearing-də yükləmirik: şəkil seçicidən
        // qayıdanda (Android) səhifə yenidən "görünür" və yazılmış mətnlər silinərdi.
        vm.Load();
        Motion.RevealSections(this);
    }
}
