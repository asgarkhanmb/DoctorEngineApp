using System.ComponentModel.DataAnnotations;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Models
{
    /// <summary>
    /// Müştəri rəyi (1–5 ulduz + şərh). Admin təsdiqləyəndən sonra tətbiqdə və saytda görünür.
    /// Bir rezervasiyaya bir rəy.
    /// </summary>
    [Index(nameof(Status), nameof(Id))]
    [Index(nameof(UserName))]
    [Index(nameof(ReservationId), IsUnique = true)]
    public class Review
    {
        public int Id { get; set; }

        [Required, MaxLength(256)]
        public string UserName { get; set; } = string.Empty;

        public int? ReservationId { get; set; }

        /// <summary>Xidmətin adı (rezervasiyadan) — saytda göstərmək üçün.</summary>
        [MaxLength(200)]
        public string? ServiceName { get; set; }

        [Range(1, 5)]
        public int Rating { get; set; }

        [MaxLength(1000)]
        public string? Text { get; set; }

        /// <summary>Pending | Approved | Rejected</summary>
        [Required, MaxLength(12)]
        public string Status { get; set; } = "Pending";

        [MaxLength(500)]
        public string? AdminReply { get; set; }

        public DateTime CreatedDate { get; set; } = DateTime.Now;
        public DateTime? ModeratedDate { get; set; }
    }
}
