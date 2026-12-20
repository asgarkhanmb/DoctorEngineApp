using System.Collections.ObjectModel;
using System.Globalization;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using DoctorEngineAndroid.Localization;
using DoctorEngineAndroid.Services;
using DoctorEngine.Contracts;

namespace DoctorEngineAndroid.ViewModels;

// =====================================================================
//  RƏQƏMSAL ZƏMANƏT KARTI
// =====================================================================

public class WarrantyCard
{
    public WarrantyCard(WarrantyCardDto dto) => Dto = dto;
    public WarrantyCardDto Dto { get; }
    public string Code => Dto.Code;
    public string CodeSpaced => Dto.Code.Length == 10 ? $"{Dto.Code[..5]} {Dto.Code[5..]}" : Dto.Code;
    public string Vehicle => $"{Dto.VehicleModel} · {Dto.VehicleYear}";
    public string Customer => Dto.CustomerFullName;
    public string Issued => Lang.T("war_issued", VehicleCard.Day(Dto.IssuedAt) ?? "");
    public string Expires => Lang.T("war_expires", VehicleCard.Day(Dto.ExpiresAt) ?? "");
    public bool IsExpired => Dto.State == "expired";
    public string StateText => Dto.State switch
    {
        "expired" => Lang.T("war_state_expired"),
        "soon" => Lang.T("war_state_soon", Dto.DaysLeft),
        _ => Lang.T("war_state_active", Dto.DaysLeft)
    };
    public Color StateColor => Dto.State switch { "expired" => Color.FromArgb("#B00F1D"), "soon" => Color.FromArgb("#B45309"), _ => Color.FromArgb("#15803D") };
    public Color StateBg => Dto.State switch { "expired" => Color.FromArgb("#FDECEE"), "soon" => Color.FromArgb("#FFF6E5"), _ => Color.FromArgb("#E9F8EF") };
    public IReadOnlyList<WarrantyPart> Items => Dto.Items.Select(i => new WarrantyPart(i)).ToList();
    public bool HasVin => !string.IsNullOrEmpty(Dto.Vin);
}

public class WarrantyPart
{
    public WarrantyPart(WarrantyCardItemDto dto) => Dto = dto;
    public WarrantyCardItemDto Dto { get; }
    public string Name => Dto.PartName;
    public string Months => Lang.T("war_months", Dto.Months);
    public string Until => Dto.Expired ? Lang.T("war_state_expired") : Lang.T("war_until", VehicleCard.Day(Dto.ExpiresAt) ?? "");
    public Color UntilColor => Dto.Expired ? Color.FromArgb("#B00F1D") : Dto.DaysLeft <= 30 ? Color.FromArgb("#B45309") : Color.FromArgb("#15803D");
}

public partial class WarrantiesViewModel : BaseViewModel
{
    private readonly CareClient _care;
    private readonly AuthService _auth;

    public ObservableCollection<WarrantyCard> Items { get; } = new();
    [ObservableProperty] private bool isRefreshing;
    [ObservableProperty] private bool isEmpty;
    public bool IsLoggedIn => _auth.IsLoggedIn;

    public WarrantiesViewModel(CareClient care, AuthService auth)
    {
        _care = care;
        _auth = auth;
    }

    protected override void OnLanguageChanged() => Items.Rebind();

    [RelayCommand]
    public async Task LoadAsync()
    {
        OnPropertyChanged(nameof(IsLoggedIn));
        if (!_auth.IsLoggedIn) { IsRefreshing = false; return; }
        await RunAsync(async () =>
        {
            Items.SyncWith((await _care.MyWarrantiesAsync()).Select(w => new WarrantyCard(w)));
            IsEmpty = Items.Count == 0;
        });
        IsRefreshing = false;
    }

    [RelayCommand] private Task Open(WarrantyCard card) => Shell.Current.GoToAsync($"warranty?code={card.Code}");
    [RelayCommand] private Task Scan() => AppNavigator.ScanAndOpenAsync();

    [RelayCommand]
    private async Task AddByCode()
    {
        var code = await Shell.Current.DisplayPromptAsync(Lang.T("war_add"), Lang.T("war_add_prompt"), Lang.T("common_add"), Lang.T("common_cancel"), maxLength: 14);
        if (string.IsNullOrWhiteSpace(code)) return;
        await RunAsync(async () =>
        {
            var card = await _care.ClaimWarrantyAsync(code.Trim());
            await LoadAsync();
            await Shell.Current.GoToAsync($"warranty?code={card.Code}");
        }, showAlert: true);
    }

    [RelayCommand] private Task Login() => Shell.Current.GoToAsync("//profile");
}

/// <summary>Kartın özü: QR kod, detallar və müddətlər, PDF, "hesabıma əlavə et".</summary>
public partial class WarrantyCardViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private readonly AuthService _auth;
    private string? _code;

    [ObservableProperty] [NotifyPropertyChangedFor(nameof(HasCard), nameof(CanClaim))] private WarrantyCard? card;
    [ObservableProperty] private ImageSource? qr;
    public bool HasCard => Card != null;
    /// <summary>Kart başqasının deyil və hələ mənə bağlı deyil.</summary>
    public bool CanClaim => Card != null && !Card.Dto.Mine;

    public WarrantyCardViewModel(CareClient care, AuthService auth)
    {
        _care = care;
        _auth = auth;
    }

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("code", out var c) && c is string s) _code = s;
    }

    protected override void OnLanguageChanged()
    {
        if (Card != null) Card = new WarrantyCard(Card.Dto);
    }

    [RelayCommand]
    public async Task LoadAsync()
    {
        if (string.IsNullOrEmpty(_code)) return;
        await RunAsync(async () =>
        {
            Card = new WarrantyCard(await _care.WarrantyAsync(_code));
            Qr = QrImage.From(Card.Dto.QrText);
        });
    }

    [RelayCommand]
    private async Task Claim()
    {
        if (Card == null) return;
        if (!_auth.IsLoggedIn)
        {
            await Alert(Lang.T("war_add"), Lang.T("war_login"));
            await Shell.Current.GoToAsync("//profile");
            return;
        }
        await RunAsync(async () =>
        {
            Card = new WarrantyCard(await _care.ClaimWarrantyAsync(Card.Code));
            await Alert(Lang.T("pe_done"), Lang.T("war_added"));
        }, showAlert: true);
    }

    [RelayCommand]
    private Task Pdf() => RunAsync(async () =>
    {
        if (Card == null) return;
        var path = await _care.DownloadAsync(_care.WarrantyPdfUrl(Card.Code), $"zemanet_{Card.Code}.pdf");
        await Microsoft.Maui.ApplicationModel.DataTransfer.Share.Default.RequestAsync(new Microsoft.Maui.ApplicationModel.DataTransfer.ShareFileRequest
        {
            Title = Lang.T("war_pdf"),
            File = new Microsoft.Maui.ApplicationModel.DataTransfer.ShareFile(path, "application/pdf")
        });
    }, showAlert: true);

    [RelayCommand]
    private async Task CopyCode()
    {
        if (Card == null) return;
        await Clipboard.Default.SetTextAsync(Card.Code);
        await Alert(Lang.T("war_code"), Lang.T("common_copied"));
    }
}

// =====================================================================
//  RƏY VƏ REYTİNQ
// =====================================================================

public class ReviewItem
{
    public ReviewItem(ReviewDto dto) => Dto = dto;
    public ReviewDto Dto { get; }
    public string Name => Dto.Name;
    public string Initial => string.IsNullOrEmpty(Dto.Name) ? "?" : Dto.Name[..1].ToUpperInvariant();
    public string? AvatarUrl => AppConfig.Absolute(Dto.AvatarUrl);
    public bool HasAvatar => AvatarUrl != null;
    public string Stars => new string('★', Dto.Rating) + new string('☆', 5 - Dto.Rating);
    public string? Text => Dto.Text;
    public bool HasText => !string.IsNullOrWhiteSpace(Dto.Text);
    public string Meta => string.Join(" · ", new[] { Dto.ServiceName, ReelItem.Ago(DateTime.TryParse(Dto.CreatedAt, CultureInfo.InvariantCulture, DateTimeStyles.None, out var d) ? d : DateTime.Now) }.Where(s => !string.IsNullOrEmpty(s)));
    public bool HasReply => !string.IsNullOrWhiteSpace(Dto.AdminReply);
    public string? Reply => Dto.AdminReply;
    public bool IsPending => Dto.Status == "Pending";
    public string StatusText => Lang.T("review_status_" + Dto.Status.ToLowerInvariant());
}

public class RatingBar
{
    public RatingBar(int stars, int count, int total) { Stars = stars; Count = count; Ratio = total == 0 ? 0 : count / (double)total; }
    public int Stars { get; }
    public int Count { get; }
    public double Ratio { get; }
    public string Label => Stars + "★";
}

public partial class ReviewsViewModel : BaseViewModel
{
    private readonly CareClient _care;
    private readonly AuthService _auth;

    public ObservableCollection<ReviewItem> Items { get; } = new();
    public ObservableCollection<ReviewItem> Mine { get; } = new();
    public ObservableCollection<RatingBar> Bars { get; } = new();
    [ObservableProperty] private double average;
    [ObservableProperty] private int count;
    [ObservableProperty] private bool hasMore;
    [ObservableProperty] private bool isRefreshing;
    public string AverageText => Average.ToString("0.0", CultureInfo.InvariantCulture);
    public string AverageStars => new string('★', (int)Math.Round(Average)) + new string('☆', 5 - (int)Math.Round(Average));
    public string CountText => Lang.T("review_count", Count);
    public bool HasMine => Mine.Count > 0;
    public bool IsEmpty => Items.Count == 0 && !IsBusy;

    public ReviewsViewModel(CareClient care, AuthService auth)
    {
        _care = care;
        _auth = auth;
        Mine.CollectionChanged += (_, _) => OnPropertyChanged(nameof(HasMine));
        Items.CollectionChanged += (_, _) => OnPropertyChanged(nameof(IsEmpty));
    }

    partial void OnAverageChanged(double value) { OnPropertyChanged(nameof(AverageText)); OnPropertyChanged(nameof(AverageStars)); }
    partial void OnCountChanged(int value) => OnPropertyChanged(nameof(CountText));
    protected override void OnLanguageChanged() { Items.Rebind(); Mine.Rebind(); OnPropertyChanged(nameof(CountText)); }

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () =>
        {
            var page = await _care.ReviewsAsync();
            Items.SyncWith(page.Items.Select(r => new ReviewItem(r)));
            HasMore = page.HasMore;
            Average = page.Average;
            Count = page.Count;
            Bars.SyncWith(Enumerable.Range(1, 5).Reverse().Select(s => new RatingBar(s, page.Distribution.ElementAtOrDefault(s - 1), page.Count)));
            // Mənim gözləmədə olan rəylərim (hələ dərc olunmayıb)
            Mine.SyncWith(_auth.IsLoggedIn
                ? (await _care.MyReviewsAsync()).Where(r => r.Status != "Approved").Select(r => new ReviewItem(r))
                : []);
        });
        IsRefreshing = false;
    }

    [RelayCommand]
    private async Task LoadMore()
    {
        if (!HasMore || Items.Count == 0) return;
        try
        {
            var page = await _care.ReviewsAsync(Items[^1].Dto.Id);
            foreach (var r in page.Items) Items.Add(new ReviewItem(r));
            HasMore = page.HasMore;
        }
        catch (ApiException ex) { ErrorMessage = ex.Message; }
    }

    [RelayCommand]
    private async Task Write()
    {
        if (!_auth.IsLoggedIn) { await Alert(Lang.T("review_title"), Lang.T("review_login")); await Shell.Current.GoToAsync("//profile"); return; }
        await Shell.Current.GoToAsync("review-new");
    }
}

/// <summary>Rəy yaz: ulduzlar + şərh. Rezervasiyadan açılıbsa — həmin təmirə bağlanır.</summary>
public partial class ReviewWriteViewModel : BaseViewModel, IQueryAttributable
{
    private readonly CareClient _care;
    private int? _reservationId;

    [ObservableProperty] private int rating = 5;
    [ObservableProperty] private string text = "";
    [ObservableProperty] private string? subtitle;
    public IReadOnlyList<int> StarValues { get; } = [1, 2, 3, 4, 5];
    public string RatingLabel => Lang.T("review_rate_" + Rating);

    public ReviewWriteViewModel(CareClient care) => _care = care;

    partial void OnRatingChanged(int value) => OnPropertyChanged(nameof(RatingLabel));

    public void ApplyQueryAttributes(IDictionary<string, object> query)
    {
        if (query.TryGetValue("reservation", out var v) && int.TryParse(v?.ToString(), out var id))
        {
            _reservationId = id;
            _ = LoadServiceAsync(id);
        }
    }

    private async Task LoadServiceAsync(int id)
    {
        try { Subtitle = (await _care.RepairAsync(id)).Service; } catch { }
    }

    [RelayCommand] private void SetRating(int value) => Rating = value;

    [RelayCommand]
    private Task Submit() => RunAsync(async () =>
    {
        await _care.CreateReviewAsync(new CreateReviewRequest(_reservationId, Rating, string.IsNullOrWhiteSpace(Text) ? null : Text.Trim()));
        await Alert(Lang.T("review_thanks"), Lang.T("review_pending"));
        await Shell.Current.GoToAsync("..");
    }, showAlert: true);
}

/// <summary>Usta: rəyləri təsdiqlə / rədd et / cavab yaz.</summary>
public partial class AdminReviewsViewModel : BaseViewModel
{
    private readonly CareClient _care;
    private string _status = "Pending";

    public ObservableCollection<ReviewItem> Items { get; } = new();
    public IReadOnlyList<FilterOption> Filters { get; } =
    [
        new FilterOption("Pending", "review_status_pending"),
        new FilterOption("Approved", "review_status_approved"),
        new FilterOption("Rejected", "review_status_rejected"),
    ];
    [ObservableProperty] private bool isRefreshing;
    public bool IsEmpty => Items.Count == 0 && !IsBusy;

    public AdminReviewsViewModel(CareClient care)
    {
        _care = care;
        Filters[0].IsSelected = true;
        Items.CollectionChanged += (_, _) => OnPropertyChanged(nameof(IsEmpty));
    }

    protected override void OnLanguageChanged() { foreach (var f in Filters) f.RefreshText(); Items.Rebind(); }

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () => Items.SyncWith((await _care.AdminReviewsAsync(_status)).Select(r => new ReviewItem(r))));
        IsRefreshing = false;
        OnPropertyChanged(nameof(IsEmpty));
    }

    [RelayCommand]
    private Task SelectFilter(FilterOption f)
    {
        foreach (var x in Filters) x.IsSelected = x == f;
        _status = f.Key;
        return LoadAsync();
    }

    [RelayCommand]
    private async Task Approve(ReviewItem item)
    {
        var reply = await Shell.Current.DisplayPromptAsync(Lang.T("review_approve"), Lang.T("review_reply_prompt"),
            Lang.T("review_approve"), Lang.T("common_cancel"), maxLength: 500, initialValue: item.Reply ?? "");
        if (reply == null) return;
        await RunAsync(async () => { await _care.ApproveReviewAsync(item.Dto.Id, reply); await LoadAsync(); }, showAlert: true);
    }

    [RelayCommand]
    private Task Reject(ReviewItem item) =>
        RunAsync(async () => { await _care.RejectReviewAsync(item.Dto.Id); await LoadAsync(); }, showAlert: true);

    [RelayCommand]
    private async Task Delete(ReviewItem item)
    {
        if (!await Confirm(Lang.T("adm_delete_title"), item.Name, Lang.T("chat_delete_btn"))) return;
        await RunAsync(async () => { await _care.DeleteReviewAsync(item.Dto.Id); Items.Remove(item); }, showAlert: true);
    }
}

// =====================================================================
//  ƏLAQƏ: xəritə, yol göstər, zəng, WhatsApp, mesaj forması
// =====================================================================

public partial class ContactViewModel : BaseViewModel
{
    private readonly ContentService _content;
    private readonly AuthService _auth;
    private HomeDto? _home;

    [ObservableProperty] private string? address;
    [ObservableProperty] private string? phone;
    [ObservableProperty] private string? email;
    [ObservableProperty] private string? hours;
    [ObservableProperty] private string? mapUrl;
    [ObservableProperty] private bool hasMap;
    public ObservableCollection<ContactPhoneDto> Phones { get; } = new();

    // Mesaj forması (saytdakı Əlaqə səhifəsi)
    [ObservableProperty] private string fullName = "";
    [ObservableProperty] private string formEmail = "";
    [ObservableProperty] private string subject = "";
    [ObservableProperty] private string message = "";

    public ContactViewModel(ContentService content, AuthService auth)
    {
        _content = content;
        _auth = auth;
    }

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () =>
        {
            _home = await _content.GetHomeAsync();
            Address = _home?.Map?.Address ?? _home?.Contact?.Address;
            Phone = _home?.Contact?.Phone;
            Email = _home?.Contact?.Email;
            Hours = string.Join("\n", new[] { _home?.Contact?.Weekdays, _home?.Contact?.Weekend }.Where(s => !string.IsNullOrWhiteSpace(s)));
            MapUrl = EmbedUrl(_home?.Map?.MapUrl);
            HasMap = MapUrl != null;
            Phones.SyncWith(_home?.Phones ?? []);
        });
        if (string.IsNullOrEmpty(FullName)) FullName = _auth.User?.FullName ?? "";
        if (string.IsNullOrEmpty(FormEmail)) FormEmail = _auth.User?.Email ?? "";
    }

    /// <summary>Saytdakı xəritə: iframe "src" linki (və ya bütöv iframe kodu) → WebView üçün HTML.</summary>
    private static string? EmbedUrl(string? map)
    {
        if (string.IsNullOrWhiteSpace(map)) return null;
        var m = System.Text.RegularExpressions.Regex.Match(map, "src=\"([^\"]+)\"");
        var url = m.Success ? m.Groups[1].Value : map.Trim();
        // Bazada linkin sonunda iframe atributlarının qalığı ola bilər: ...embed?pb=..." width="600" ...
        var cut = url.IndexOfAny([(char)34, (char)32, (char)13, (char)10]);   // " boşluq CR LF
        if (cut > 0) url = url[..cut];
        return url.StartsWith("http", StringComparison.OrdinalIgnoreCase) ? url : null;
    }

    public HtmlWebViewSource? MapHtml => MapUrl == null ? null : new HtmlWebViewSource
    {
        Html = $"<html><head><meta name='viewport' content='width=device-width,initial-scale=1'><style>html,body{{margin:0;height:100%}}iframe{{border:0;width:100%;height:100%}}</style></head><body><iframe src='{MapUrl}' loading='lazy' allowfullscreen></iframe></body></html>"
    };

    partial void OnMapUrlChanged(string? value) => OnPropertyChanged(nameof(MapHtml));

    [RelayCommand] private Task Navigate() => Directions.NavigateAsync(Address, _home?.Map?.MapUrl);
    [RelayCommand] private Task Call() => Directions.CallAsync(Phone);
    [RelayCommand] private Task CallNumber(ContactPhoneDto p) => Directions.CallAsync(p.PhoneNumber);
    [RelayCommand] private Task WhatsApp() => _home?.WhatsApp?.Link is { } link ? Directions.OpenUrlAsync(link) : Directions.WhatsAppAsync(_home?.Contact?.WhatsApp ?? Phone);
    [RelayCommand] private Task SendEmail() => Directions.EmailAsync(Email);

    [RelayCommand]
    private Task Send() => RunAsync(async () =>
    {
        if (string.IsNullOrWhiteSpace(FullName) || string.IsNullOrWhiteSpace(FormEmail) || string.IsNullOrWhiteSpace(Message))
            throw new ApiException(Lang.T("contact_err"), System.Net.HttpStatusCode.BadRequest);
        var result = await _content.SendContactAsync(new ContactMessageRequest(FullName.Trim(), FormEmail.Trim(),
            string.IsNullOrWhiteSpace(Subject) ? Lang.T("contact_default_subject") : Subject.Trim(), Message.Trim()));
        Subject = Message = "";
        await Alert(Lang.T("pe_done"), result.Message);
    }, showAlert: true);
}

// =====================================================================
//  SAXLANILAN VİDEOLAR
// =====================================================================

public partial class ReelsSavedViewModel : BaseViewModel
{
    private readonly ReelsService _reels;
    private readonly ReelsViewModel _feed;

    public ObservableCollection<ReelDto> Items { get; } = new();
    [ObservableProperty] private bool isRefreshing;
    [ObservableProperty] private bool isEmpty;

    public ReelsSavedViewModel(ReelsService reels, ReelsViewModel feed)
    {
        _reels = reels;
        _feed = feed;
    }

    [RelayCommand]
    public async Task LoadAsync()
    {
        await RunAsync(async () =>
        {
            Items.SyncWith((await _reels.SavedAsync()).Items);
            IsEmpty = Items.Count == 0;
        });
        IsRefreshing = false;
    }

    [RelayCommand]
    private async Task Open(ReelDto reel)
    {
        await Shell.Current.GoToAsync("//reels");
        await _feed.ShowReelAsync(reel.Id, false);
    }

    public static string? Thumb(ReelDto r) => AppConfig.Absolute(r.VideoUrl);
}
