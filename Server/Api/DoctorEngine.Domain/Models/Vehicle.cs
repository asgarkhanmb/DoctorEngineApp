using System.ComponentModel.DataAnnotations;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Models
{
    /// <summary>
    /// "Mənim avtomobilim" (qaraj): istifadəçinin maşını. Növbəti yağ dəyişmə / baxım vaxtı
    /// servis qeydlərindən hesablanır və ReminderWorker vaxtı çatanda bildiriş göndərir.
    /// </summary>
    [Index(nameof(UserName))]
    public class Vehicle
    {
        public int Id { get; set; }

        [Required, MaxLength(256)]
        public string UserName { get; set; } = string.Empty;

        [Required, MaxLength(60)]
        public string Make { get; set; } = string.Empty;   // marka

        [Required, MaxLength(60)]
        public string Model { get; set; } = string.Empty;

        public int Year { get; set; }

        [MaxLength(17)]
        public string? Vin { get; set; }

        [MaxLength(20)]
        public string? Plate { get; set; }   // dövlət nömrəsi

        /// <summary>Son qeyd olunan yürüş (km).</summary>
        public int Mileage { get; set; }
        public DateTime MileageUpdatedAt { get; set; } = DateTime.Now;

        /// <summary>Yağ dəyişmə intervalı (km / ay). Standart 10 000 km və ya 12 ay.</summary>
        public int OilIntervalKm { get; set; } = 10000;
        public int OilIntervalMonths { get; set; } = 12;

        /// <summary>Texniki baxım intervalı (ay). Standart 12 ay.</summary>
        public int ServiceIntervalMonths { get; set; } = 12;

        /// <summary>Növbəti yağ dəyişmə (tarix və ya km — hansı əvvəl çatarsa).</summary>
        public DateTime? NextOilDate { get; set; }
        public int? NextOilKm { get; set; }

        /// <summary>Növbəti texniki baxım tarixi.</summary>
        public DateTime? NextServiceDate { get; set; }

        public DateTime CreatedDate { get; set; } = DateTime.Now;
    }

    /// <summary>Maşının servis tarixçəsi: yağ dəyişmə, baxım, təmir (rezervasiyadan avtomatik və ya əl ilə).</summary>
    [Index(nameof(VehicleId), nameof(Date))]
    public class VehicleServiceRecord
    {
        public int Id { get; set; }
        public int VehicleId { get; set; }

        /// <summary>oil | service | repair | tires | other</summary>
        [Required, MaxLength(16)]
        public string Kind { get; set; } = "other";

        [Required, MaxLength(120)]
        public string Title { get; set; } = string.Empty;

        [MaxLength(1000)]
        public string? Notes { get; set; }

        public DateTime Date { get; set; }
        public int? Mileage { get; set; }
        public decimal? Cost { get; set; }

        /// <summary>DoctorEngine-də edilən təmirdirsə — rezervasiya.</summary>
        public int? ReservationId { get; set; }

        public DateTime CreatedDate { get; set; } = DateTime.Now;
    }
}
