<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\News;
use App\Models\Testimonial;
use App\Models\Contact;
use App\Models\Schedule;
use App\Models\Achievement;
use App\Models\Overview;
use App\Models\CourseOffer;
use App\Models\Reason;

class HomeController extends Controller
{
    public function index()
    {
        $featuredCourses = Course::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->take(8)
            ->get();
            
        // Get featured teachers first, then active teachers if not enough featured ones
        $featuredTeachers = Teacher::where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->take(8)
            ->get();
            
        // If we don't have enough featured teachers, get more active teachers
        if ($featuredTeachers->count() < 4) {
            $additionalTeachers = Teacher::where('is_active', true)
                ->whereNotIn('id', $featuredTeachers->pluck('id'))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->take(8 - $featuredTeachers->count())
                ->get();
                
            $featuredTeachers = $featuredTeachers->merge($additionalTeachers);
        }
            
        $latestNews = News::where('is_published', true)
            ->orderBy('published_at', 'desc')
            ->take(3)
            ->get();
            
        // Get achievements for golden board - only exam achievements
        $examAchievements = Achievement::where('category', 'exam')
            ->where('is_active', true)
            ->orderBy('rank')
            ->orderBy('sort_order')
            ->take(6)
            ->get();
            
        // Lấy slider từ database
        $sliders = \App\Models\Slider::active()->ordered()->get();
        
        // Testimonials (Học viên nói gì)
        $testimonials = Testimonial::active()->ordered()->take(9)->get();
        
        // Overview content
        $overview = Overview::active()->first();
        
        // Course offers
        $courseOffers = CourseOffer::active()->ordered()->take(4)->get();
        
        // Reasons (Tại sao chọn Thanh Cúc)
        $reasons = Reason::active()->ordered()->take(6)->get();
        
        return view('home', compact(
            'featuredCourses', 
            'featuredTeachers', 
            'latestNews',
            'examAchievements', 
            'sliders',
            'testimonials',
            'overview',
            'courseOffers',
            'reasons'
        ));
    }
    
    public function about()
    {
        // Lấy thông tin từ Settings cho trang About
        $aboutData = [
            'overview_title' => \App\Models\Setting::get('about_overview_title', 'TỔNG QUAN TRUNG TÂM ANH NGỮ SEC'),
            'overview_content' => \App\Models\Setting::get('about_overview_content', 'SEC Tiếng Anh Đơn Giản ra đời vào ngày 23/03/2017, với những phương pháp học tiếng Anh cực kỳ đơn giản và hiệu quả. Ngay từ khi thành lập, SEC đã trở thành nơi uy tín của hàng ngàn học sinh, sinh viên. Mỗi tháng, SEC tuyển sinh từ 600 đến 700 học viên mới, minh chứng cho chất lượng giảng dạy của trung tâm.'),
            'mission' => \App\Models\Setting::get('about_mission', 'SEC có sứ mệnh biến Tiếng Anh thành môn học dễ dàng chinh phục cho mọi trình độ. Chúng tôi cam kết mang đến phương pháp học đơn giản, hiệu quả và khoa học.'),
            'vision' => \App\Models\Setting::get('about_vision', 'SEC định hướng phát triển thành Trung tâm Anh ngữ số 1 Việt Nam về phổ cập phương pháp Tiếng Anh đơn giản đến mọi lứa tuổi.'),
            'core_values' => \App\Models\Setting::get('about_core_values', json_encode([
                [
                    'title' => 'Chất Lượng',
                    'description' => 'Cam kết chất lượng giảng dạy cao nhất',
                    'icon' => 'fas fa-graduation-cap'
                ],
                [
                    'title' => 'Tận Tâm',
                    'description' => 'Đặt lợi ích học viên lên hàng đầu',
                    'icon' => 'fas fa-heart'
                ],
                [
                    'title' => 'Sáng Tạo',
                    'description' => 'Phương pháp học tập đổi mới',
                    'icon' => 'fas fa-lightbulb'
                ],
                [
                    'title' => 'Hiệu Quả',
                    'description' => 'Kết quả học tập rõ ràng',
                    'icon' => 'fas fa-chart-line'
                ]
            ]))
        ];
        
        return view('about', compact('aboutData'));
    }
    
    public function news()
    {
        $germanKnowledge = News::where('is_published', true)
            ->where('category', 'KIẾN THỨC TIẾNG ĐỨC')
            ->orderBy('published_at', 'desc')
            ->take(6)
            ->get();
            
        $companyActivities = News::where('is_published', true)
            ->where('category', 'HOẠT ĐỘNG CÔNG TY')
            ->orderBy('published_at', 'desc')
            ->take(6)
            ->get();
            
        $settings = \App\Services\DuHocDucService::getSettings();

        return view('news.index', compact('germanKnowledge', 'companyActivities', 'settings'));
    }
    
    public function newsDetail($slug)
    {
        $article = News::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();
            
        return view('news.detail', compact('article'));
    }
    
    public function schedule()
    {
        // Get published schedules ordered by start date
        $schedules = Schedule::where('status', 'published')
            ->orderBy('start_date')
            ->orderBy('sort_order')
            ->get();
            
        // Get featured schedules for highlights
        $featuredSchedules = Schedule::where('status', 'published')
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get();
            
        // Get popular schedules
        $popularSchedules = Schedule::where('status', 'published')
            ->where('is_popular', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get();
            
        // Get schedules starting soon (within 7 days)
        $upcomingSchedules = Schedule::where('status', 'published')
            ->where('start_date', '<=', now()->addDays(7))
            ->where('start_date', '>=', now())
            ->orderBy('start_date')
            ->get();
            
        // Lấy thông tin liên hệ từ database (Settings)
        $contactInfo = \App\Models\Setting::where('key', 'company_phone_display')->first();
        $contactPhone = $contactInfo ? $contactInfo->value : '';
        
        return view('schedule', compact(
            'schedules', 
            'featuredSchedules', 
            'popularSchedules', 
            'upcomingSchedules',
            'contactPhone'
        ));
    }
    
    public function results()
    {
        // Lấy bảng điểm học viên
        $scores = \App\Models\StudentResult::scores()->active()->ordered()->get();
        
        // Lấy phản hồi học viên
        $feedbacks = \App\Models\StudentResult::feedbacks()->active()->ordered()->get();
        
        // Lấy thống kê tổng quan
        $totalScores = \App\Models\StudentResult::scores()->active()->count();
        $totalFeedbacks = \App\Models\StudentResult::feedbacks()->active()->count();
        $featuredResults = \App\Models\StudentResult::active()->featured()->ordered()->take(6)->get();
        
        // Lấy ưu đãi khóa học từ database
        $courseOffers = CourseOffer::active()->ordered()->take(4)->get();
        
        return view('results', compact(
            'scores', 
            'feedbacks', 
            'totalScores', 
            'totalFeedbacks', 
            'featuredResults',
            'courseOffers'
        ));
    }
    
    public function trial()
    {
        return view('trial');
    }
    
    public function onlineTest()
    {
        return view('online-test');
    }
    
    public function duHocDuc()
    {
        $settings = \App\Services\DuHocDucService::getSettings();
        return view('du-hoc-duc', compact('settings'));
    }

    public function duHocDieuDuong()
    {
        $settings = \App\Services\DuHocDucService::getSettings();
        return view('du-hoc-dieu-duong', compact('settings'));
    }

    public function duHocDucSubmit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:255',
            'email' => 'bail|nullable|max:254|email',
            'message' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'email.email' => 'Email không đúng định dạng.',
            'email.max' => 'Email quá dài (tối đa 254 ký tự).',
        ]);

        $fullMessage = '';
        if ($request->filled('address')) {
            $fullMessage .= "Địa chỉ: " . $request->address . "\n";
        }
        if ($request->filled('message')) {
            $fullMessage .= "Nội dung quan tâm: " . $request->message;
        }

        try {
            Contact::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'program' => 'Du học nghề CHLB Đức',
                'message' => trim($fullMessage) ?: 'Đăng ký tư vấn chương trình Du học nghề CHLB Đức',
                'status' => 'new',
            ]);
        } catch (\Throwable $e) {
            \Log::error('DuHocDuc submission DB note: ' . $e->getMessage());
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi thông tin đăng ký tư vấn du học Đức! Trung tâm sẽ liên hệ với bạn trong thời gian sớm nhất.');
    }

    public function examSchedule()
    {
        return redirect()->route('du-hoc-duc');
    }
    
    public function contactPage()
    {
        return view('contact');
    }
    
    public function contactSubmit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'bail|nullable|max:254|email',
            'course' => 'required|string|max:100',
            'message' => 'nullable|string|max:1000',
            'selected_course_id' => 'nullable|integer',
            'selected_course_name' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'email.email' => 'Email không hợp lệ.',
            'email.max' => 'Email quá dài (tối đa 254 ký tự).',
            'course.required' => 'Vui lòng chọn chương trình quan tâm.',
        ]);
        
        // Tạo message với thông tin khóa học cụ thể nếu có
        $message = $request->message;
        if ($request->selected_course_name) {
            $message = "Khóa học quan tâm: " . $request->selected_course_name . "\n\n" . ($message ?: '');
        }
        
        // Lưu thông tin liên hệ vào database
        Contact::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'program' => $request->course,
            'message' => $message,
            'status' => 'new',
        ]);
        
        $successMessage = 'Cảm ơn bạn đã đăng ký! Chúng tôi sẽ liên hệ với bạn trong thời gian sớm nhất để tư vấn về chương trình ' . $request->course . '.';
        
        if ($request->selected_course_name) {
            $successMessage .= ' Chúng tôi đã ghi nhận bạn quan tâm đến khóa học "' . $request->selected_course_name . '".';
        }
        
        return back()->with('success', $successMessage);
    }
    
    public function trialSubmit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'bail|nullable|max:254|email',
            'program' => 'required|string|max:100',
            'message' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'email.email' => 'Email không hợp lệ.',
            'email.max' => 'Email quá dài (tối đa 254 ký tự).',
            'program.required' => 'Vui lòng chọn chương trình quan tâm.',
        ]);
        
        // Lưu thông tin đăng ký học thử
        Contact::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'program' => $request->program . ' (Học thử miễn phí)',
            'message' => $request->message,
            'status' => 'new',
        ]);
        
        return back()->with('success', 'Đăng ký học thử thành công! Chúng tôi sẽ liên hệ với bạn để sắp xếp lịch học thử miễn phí.');
    }
    
    public function onlineTestSubmit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'bail|nullable|max:254|email',
            'current_level' => 'nullable|string|max:50',
            'message' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'email.email' => 'Email không hợp lệ.',
            'email.max' => 'Email quá dài (tối đa 254 ký tự).',
        ]);
        
        // Lưu thông tin đăng ký kiểm tra trình độ
        Contact::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'program' => 'Kiểm tra trình độ online' . ($request->current_level ? ' - Trình độ hiện tại: ' . $request->current_level : ''),
            'message' => $request->message,
            'status' => 'new',
        ]);
        
        return back()->with('success', 'Đăng ký kiểm tra trình độ thành công! Chúng tôi sẽ liên hệ với bạn để hướng dẫn thực hiện bài kiểm tra.');
    }
}
