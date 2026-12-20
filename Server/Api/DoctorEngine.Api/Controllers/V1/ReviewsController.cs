using DoctorEngine.Contracts;
using DoctorEngineApp.Data;
using DoctorEngineApp.Helpers;
using DoctorEngineApp.Localization;
using DoctorEngineApp.Models;
using DoctorEngineApp.Services;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorEngine.Api.Controllers.V1
{
    /// <summary>
    /// Rəy və reytinq: təmirdən sonra 1–5 ulduz + şərh. Admin təsdiqləyir → tətbiqdə və saytda görünür.
    /// </summary>
    [ApiController]
    [Route("api/v1/reviews")]
    [Produces("application/json")]
    [IgnoreAntiforgeryToken]
    public class ReviewsController : ControllerBase
    {
        private readonly AppDbContext _db;
        private readonly AppNotifier _notifier;

        public ReviewsController(AppDbContext db, AppNotifier notifier)
        {
            _db = db;
            _notifier = notifier;
        }

        private string? Me => User.Identity?.IsAuthenticated == true ? User.Identity.Name : null;

        /// <summary>Təsdiqlənmiş rəylər (hamıya açıq) + orta reytinq. Növbəti səhifə: ?before={son Id}.</summary>
        [HttpGet]
        public async Task<ActionResult<ReviewPageDto>> List([FromQuery] int? before, [FromQuery] int take = 20)
        {
            take = Math.Clamp(take, 1, 50);
            var q = _db.Reviews.AsNoTracking().Where(r => r.Status == "Approved");
            var stats = await q.GroupBy(r => r.Rating).Select(g => new { Rating = g.Key, Count = g.Count() }).ToListAsync();
            if (before is > 0) q = q.Where(r => r.Id < before);
            var rows = await q.OrderByDescending(r => r.Id).Take(take + 1).ToListAsync();
            var hasMore = rows.Count > take;
            if (hasMore) rows.RemoveAt(rows.Count - 1);

            var count = stats.Sum(s => s.Count);
            var avg = count == 0 ? 0 : Math.Round(stats.Sum(s => s.Rating * s.Count) / (double)count, 1);
            var dist = Enumerable.Range(1, 5).Select(i => stats.FirstOrDefault(s => s.Rating == i)?.Count ?? 0).ToList();
            return Ok(new ReviewPageDto(await ToDtosAsync(rows, publicView: true), hasMore, avg, count, dist));
        }

        /// <summary>Mənim rəylərim (statusu ilə).</summary>
        [HttpGet("mine")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
        public async Task<ActionResult<IReadOnlyList<ReviewDto>>> Mine()
        {
            var me = Me!;
            var rows = await _db.Reviews.AsNoTracking().Where(r => r.UserName == me).OrderByDescending(r => r.Id).Take(50).ToListAsync();
            return Ok(await ToDtosAsync(rows));
        }

        /// <summary>Rəy yaz. ReservationId verilsə — öz rezervasiyası olmalıdır (bir rezervasiyaya bir rəy).</summary>
        [HttpPost]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme)]
        public async Task<ActionResult<ReviewDto>> Create([FromBody] CreateReviewRequest request)
        {
            var me = Me!;
            if (request.Rating is < 1 or > 5) return Error(400, L.T("1-dən 5-ə qədər ulduz seçin."));
            var text = string.IsNullOrWhiteSpace(request.Text) ? null : request.Text.Trim();
            if (text is { Length: > 1000 }) text = text[..1000];

            string? service = null;
            if (request.ReservationId is int rid)
            {
                var res = await _db.Reservations.AsNoTracking().Include(r => r.Service).FirstOrDefaultAsync(r => r.Id == rid && r.UserName == me);
                if (res == null) return Error(404, L.T("Rezervasiya tapılmadı."));
                if (res.Status == "Rejected") return Error(400, L.T("Rədd edilmiş rezervasiyaya rəy yazmaq olmaz."));
                if (await _db.Reviews.AnyAsync(r => r.ReservationId == rid)) return Error(409, L.T("Bu təmirə artıq rəy yazmısınız."));
                service = res.Service?.Name;
            }
            else if (await _db.Reviews.AnyAsync(r => r.UserName == me && r.ReservationId == null && r.Status == "Pending"))
            {
                return Error(409, L.T("Əvvəlki rəyiniz hələ yoxlanılır."));
            }

            var review = new Review
            {
                UserName = me,
                ReservationId = request.ReservationId,
                ServiceName = service,
                Rating = request.Rating,
                Text = text,
                Status = "Pending",
                CreatedDate = AzTime.Now
            };
            _db.Reviews.Add(review);
            try { await _db.SaveChangesAsync(); }
            catch (DbUpdateException) { return Error(409, L.T("Bu təmirə artıq rəy yazmısınız.")); }

            // Usta tətbiq bildirişi ilə görsün
            var admins = await AdminsAsync();
            foreach (var a in admins.Where(a => !string.Equals(a, me, StringComparison.OrdinalIgnoreCase)))
                await _notifier.NotifyAsync(a, "review_new", me, refId: review.Id, snippet: new string('★', review.Rating) + (text == null ? "" : " " + text));

            return Ok((await ToDtosAsync([review]))[0]);
        }

        // ================= ADMİN =================

        [HttpGet("admin")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme, Roles = "Admin")]
        public async Task<ActionResult<IReadOnlyList<ReviewDto>>> AdminList([FromQuery] string? status = "Pending")
        {
            var q = _db.Reviews.AsNoTracking();
            if (!string.IsNullOrEmpty(status)) q = q.Where(r => r.Status == status);
            var rows = await q.OrderByDescending(r => r.Id).Take(200).ToListAsync();
            return Ok(await ToDtosAsync(rows));
        }

        [HttpPost("{id:int}/approve")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme, Roles = "Admin")]
        public async Task<ActionResult<ReviewDto>> Approve(int id, [FromBody] ModerateReviewRequest? request)
        {
            var r = await _db.Reviews.FirstOrDefaultAsync(x => x.Id == id);
            if (r == null) return Error(404, L.T("Rəy tapılmadı."));
            var wasApproved = r.Status == "Approved";
            r.Status = "Approved";
            r.AdminReply = string.IsNullOrWhiteSpace(request?.Reply) ? r.AdminReply : request!.Reply!.Trim()[..Math.Min(500, request.Reply.Trim().Length)];
            r.ModeratedDate = AzTime.Now;
            await _db.SaveChangesAsync();
            if (!wasApproved)
                await _notifier.NotifyAsync(r.UserName, "review_approved", User.Identity!.Name!, refId: r.Id, snippet: new string('★', r.Rating));
            return Ok((await ToDtosAsync([r]))[0]);
        }

        [HttpPost("{id:int}/reject")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme, Roles = "Admin")]
        public async Task<ActionResult<ReviewDto>> Reject(int id)
        {
            var r = await _db.Reviews.FirstOrDefaultAsync(x => x.Id == id);
            if (r == null) return Error(404, L.T("Rəy tapılmadı."));
            r.Status = "Rejected";
            r.ModeratedDate = AzTime.Now;
            await _db.SaveChangesAsync();
            return Ok((await ToDtosAsync([r]))[0]);
        }

        [HttpDelete("{id:int}")]
        [Authorize(AuthenticationSchemes = JwtBearerDefaults.AuthenticationScheme, Roles = "Admin")]
        public async Task<IActionResult> Delete(int id)
        {
            await _db.Notifications.Where(n => n.RefId == id && (n.Type == "review_new" || n.Type == "review_approved")).ExecuteDeleteAsync();
            var n = await _db.Reviews.Where(r => r.Id == id).ExecuteDeleteAsync();
            return n == 0 ? Error(404, L.T("Rəy tapılmadı.")) : NoContent();
        }

        // ================= KÖMƏKÇİLƏR =================

        private async Task<List<string>> AdminsAsync() =>
            await (from u in _db.Users
                   join ur in _db.UserRoles on u.Id equals ur.UserId
                   join role in _db.Roles on ur.RoleId equals role.Id
                   where role.Name == "Admin"
                   select u.UserName!).ToListAsync();

        /// <param name="publicView">Hamıya açıq siyahıda istifadəçi adı gizlədilir.</param>
        private async Task<List<ReviewDto>> ToDtosAsync(IReadOnlyList<Review> rows, bool publicView = false)
        {
            var names = rows.Select(r => r.UserName).Distinct().ToList();
            var users = (await _db.Users.AsNoTracking().Where(u => names.Contains(u.UserName!))
                    .Select(u => new { u.UserName, u.FullName, u.ProfileImage }).ToListAsync())
                .ToDictionary(u => u.UserName!, StringComparer.OrdinalIgnoreCase);
            return rows.Select(r =>
            {
                users.TryGetValue(r.UserName, out var u);
                var name = string.IsNullOrWhiteSpace(u?.FullName) ? r.UserName : u!.FullName;
                return new ReviewDto(r.Id, publicView ? "" : r.UserName, name,
                    string.IsNullOrEmpty(u?.ProfileImage) ? null : "/uploads/avatars/" + u!.ProfileImage,
                    r.Rating, r.Text, r.ServiceName == null ? null : L.T(r.ServiceName),
                    r.CreatedDate.ToString("yyyy-MM-ddTHH:mm:ss"), r.Status, r.AdminReply);
            }).ToList();
        }

        private ObjectResult Error(int code, string message) => StatusCode(code, new ApiError(message, code));
    }
}
