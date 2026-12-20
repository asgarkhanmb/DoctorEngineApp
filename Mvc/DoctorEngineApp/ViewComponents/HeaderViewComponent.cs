using DoctorEngineApp.Data;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngineApp.ViewComponents
{
    public class HeaderViewComponent : ViewComponent
    {
        private readonly AppDbContext _db;

        public HeaderViewComponent(AppDbContext db) => _db = db;

        /// <summary>Menyudakı "Xidmətlər" açılan paneli: kateqoriyalar (ad, ikon, alt xidmət sayı).</summary>
        public record NavService(int Id, string Name, string? Icon, int Count);

        public async Task<IViewComponentResult> InvokeAsync()
        {
            var services = await _db.ServiceCategories
                .AsNoTracking()
                .OrderBy(c => c.Id)
                .Take(8)
                .Select(c => new NavService(c.Id, c.Name, c.Icon, c.SubServices.Count))
                .ToListAsync();

            return View(services);
        }
    }
}
