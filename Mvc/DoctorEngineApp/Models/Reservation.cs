using Microsoft.EntityFrameworkCore;
using System.ComponentModel.DataAnnotations;

namespace DoctorEngineApp.Models
{
    [Index(nameof(TrackingCode), IsUnique = true)]
    [Index(nameof(UserName))]
    public class Reservation:BaseEntity
    {
        public string FullName { get; set; }
        public string Phone { get; set; }
        public string WhatsApp { get; set; }

        public int ServiceId { get; set; }
        public Service Service { get; set; }
        [Required]
        public DateTime DateTime { get; set; }
        public string Note { get; set; }

        public string Status { get; set; } = "Pending";
        public string? RejectionReason { get; set; }

        // Müştərinin statusu canlı izləməsi üçün gizli kod (32 hex simvol).
        // Köhnə rezervasiyalarda boş ola bilər.
        [MaxLength(32)]
        public string? TrackingCode { get; set; }

        // Tətbiqdən daxil olmuş istifadəçi rezervasiya edibsə — "Mənim rezervasiyalarım", bildirişlər, rəy
        [MaxLength(256)]
        public string? UserName { get; set; }

        // Qarajdan seçilmiş maşın — təmir "Hazırdır" olanda servis tarixçəsinə avtomatik yazılır
        public int? VehicleId { get; set; }

        // Təmir mərhələsi (RepairStages): null — hələ başlamayıb; tarixçə ReservationStages cədvəlindədir
        [MaxLength(16)]
        public string? Stage { get; set; }
        public DateTime? StageUpdatedAt { get; set; }
    }
}
