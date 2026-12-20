using DoctorEngineApp.Models;
using Microsoft.AspNetCore.Identity.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Data
{
    public class AppDbContext : IdentityDbContext<AppUser>
    {
        public AppDbContext(DbContextOptions<AppDbContext> options):base(options){}


        public DbSet<Slider> Sliders { get; set; }
        public DbSet<Inform>Informs { get; set; }
        public DbSet<About> Abouts { get; set; }
        public DbSet<ServiceCategory> ServiceCategories { get; set; } = null!;
        public DbSet<SubService> SubServices { get; set; } = null!;
        public DbSet<Service>Services { get; set; } = null!;
        public DbSet<Reservation> Reservations { get; set; }
        public DbSet<Technician> Technicians { get; set; }
        public DbSet<ContactInfo> ContactInfos { get; set; }
        public DbSet<ContactPhone>ContactPhones { get; set; }
        public DbSet<Map>Maps { get; set; }
        public DbSet<ContactMessage> ContactMessages { get; set; }
        public DbSet<WhatsappSetting> WhatsappSettings { get; set; }
        public DbSet<ChatMessage> ChatMessages { get; set; }
        public DbSet<ChatConversation> ChatConversations { get; set; } = null!;   // şəxsi yazışmalar (✓✓ vəziyyəti)
        public DbSet<ChatReaction> ChatReactions { get; set; } = null!;           // mesaj reaksiyaları
        public DbSet<ChatGroup> ChatGroups { get; set; } = null!;                 // çat qrupları
        public DbSet<ChatGroupMember> ChatGroupMembers { get; set; } = null!;     // qrup üzvləri (✓✓ vəziyyəti)
        public DbSet<ChatClear> ChatClears { get; set; } = null!;                 // "yazışmanı sil" (yalnız mənim üçün)
        public DbSet<PushSubscription> PushSubscriptions { get; set; } = null!;
        public DbSet<RefreshToken> RefreshTokens { get; set; } = null!;   // tətbiqlərin giriş tokenləri
        public DbSet<Warranty> Warranties { get; set; }
        public DbSet<WarrantyItem> WarrantyItems { get; set; }
        public DbSet<SiteSetting> SiteSettings { get; set; } = null!;
        public DbSet<ContentTranslation> ContentTranslations { get; set; } = null!;   // AI tərcümələri (en/ru/tr)
        public DbSet<Reel> Reels { get; set; } = null!;                     // "Videolar" lenti (Reels)
        public DbSet<ReelLike> ReelLikes { get; set; } = null!;
        public DbSet<ReelComment> ReelComments { get; set; } = null!;
        public DbSet<ReelCommentLike> ReelCommentLikes { get; set; } = null!;   // rəy bəyənmələri
        public DbSet<AppNotification> Notifications { get; set; } = null!;   // tətbiq daxili bildirişlər (bəyənmə, rəy, cavab)
        public DbSet<ReelSave> ReelSaves { get; set; } = null!;              // yadda saxlanılan videolar
        public DbSet<ReelTag> ReelTags { get; set; } = null!;                // video heşteqləri
        public DbSet<Vehicle> Vehicles { get; set; } = null!;                // qaraj: istifadəçinin maşınları
        public DbSet<VehicleServiceRecord> VehicleServiceRecords { get; set; } = null!;   // servis tarixçəsi
        public DbSet<ReservationStage> ReservationStages { get; set; } = null!;           // təmir mərhələləri
        public DbSet<ReservationStagePhoto> ReservationStagePhotos { get; set; } = null!;
        public DbSet<Review> Reviews { get; set; } = null!;                  // rəy və reytinq
        public DbSet<DeviceToken> DeviceTokens { get; set; } = null!;        // mobil push tokenləri (FCM / APNs)
        public DbSet<ReminderLog> ReminderLogs { get; set; } = null!;        // göndərilmiş xatırlatmalar

        protected override void OnModelCreating(ModelBuilder builder)
        {
            base.OnModelCreating(builder);

            builder.Entity<ContentTranslation>()
                .HasIndex(t => new { t.SourceHash, t.Lang })
                .IsUnique();

            builder.Entity<VehicleServiceRecord>().Property(r => r.Cost).HasPrecision(10, 2);
            builder.Entity<ReservationStage>().HasMany(s => s.Photos).WithOne().HasForeignKey(p => p.StageId).OnDelete(DeleteBehavior.Cascade);
        }
    }
}
