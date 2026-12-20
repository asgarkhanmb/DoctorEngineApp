using DoctorEngineAndroid.Views;

namespace DoctorEngineAndroid;

public partial class AppShell : Shell
{
    public AppShell()
    {
        InitializeComponent();
        // Tablardan kənar ekranlar (yuxarıdan açılır, "geri" ilə qayıdılır)
        Routing.RegisterRoute("booking", typeof(BookingPage));      // rezervasiya (alt menyuda yeri "Videolar"a verildi)
        Routing.RegisterRoute("ai", typeof(AiPage));
        Routing.RegisterRoute("reel-comments", typeof(ReelCommentsPage));
        Routing.RegisterRoute("reel-new", typeof(ReelNewPage));   // admin: video paylaş
        Routing.RegisterRoute("profile-edit", typeof(EditProfilePage));
        Routing.RegisterRoute("chat-group", typeof(ChatGroupPage));
        Routing.RegisterRoute("chat-new", typeof(ChatNewPage));       // yeni çat: istifadəçi seç   // usta: qrup yarat / redaktə
        // Mobil admin panel (yalnız Admin rolu — server də yoxlayır)
        Routing.RegisterRoute("admin", typeof(AdminPage));
        Routing.RegisterRoute("admin-reservations", typeof(AdminReservationsPage));
        Routing.RegisterRoute("admin-messages", typeof(AdminMessagesPage));
        Routing.RegisterRoute("admin-users", typeof(AdminUsersPage));
        Routing.RegisterRoute("admin-section", typeof(AdminSectionPage));
        Routing.RegisterRoute("admin-form", typeof(AdminFormPage));
        // Qaraj, təmir izləmə, zəmanət, rəylər, əlaqə, saxlanılan videolar
        Routing.RegisterRoute("garage", typeof(GaragePage));
        Routing.RegisterRoute("vehicle", typeof(VehiclePage));
        Routing.RegisterRoute("vehicle-edit", typeof(VehicleEditPage));
        Routing.RegisterRoute("service-record", typeof(ServiceRecordPage));
        Routing.RegisterRoute("repairs", typeof(RepairsPage));
        Routing.RegisterRoute("repair", typeof(RepairPage));
        Routing.RegisterRoute("admin-repair", typeof(AdminRepairPage));
        Routing.RegisterRoute("warranties", typeof(WarrantiesPage));
        Routing.RegisterRoute("warranty", typeof(WarrantyCardPage));
        Routing.RegisterRoute("reviews", typeof(ReviewsPage));
        Routing.RegisterRoute("review-new", typeof(ReviewWritePage));
        Routing.RegisterRoute("admin-reviews", typeof(AdminReviewsPage));
        Routing.RegisterRoute("contact", typeof(ContactPage));
        Routing.RegisterRoute("reels-saved", typeof(ReelsSavedPage));
        Routing.RegisterRoute("photo", typeof(PhotoPage));
    }
}
