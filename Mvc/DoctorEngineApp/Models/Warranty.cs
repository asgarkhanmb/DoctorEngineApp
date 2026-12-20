using System.ComponentModel.DataAnnotations;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.Models
{
    [Index(nameof(Code), IsUnique = true)]
    [Index(nameof(UserName))]
    public class Warranty:BaseEntity
    {
        public string CustomerFullName { get; set; } 
        public string VehicleModel { get; set; }     
        public int VehicleYear { get; set; }         
        public string Terms { get; set; }          
        public List<WarrantyItem> Items { get; set; }

        // Rəqəmsal zəmanət kartı: QR kodda / PDF-də olan kod (12 simvol, təxmin edilə bilməz).
        // Köhnə sənədlərdə boş ola bilər — ilk müraciətdə yaradılır.
        [MaxLength(16)]
        public string? Code { get; set; }

        // Kartın sahibi (tətbiqdə "Zəmanətlərim"): admin istifadəçi adını yazır və ya müştəri kodu skan edib özünə əlavə edir
        [MaxLength(256)]
        public string? UserName { get; set; }

        [MaxLength(30)]
        public string? CustomerPhone { get; set; }

        [MaxLength(17)]
        public string? Vin { get; set; }
    }
}
