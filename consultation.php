<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Đăng ký tư vấn | EduCare Language Center';
$bodyClass = 'public-page';
$extraStyles = ['assets/css/public.css', 'assets/css/chatbot.css'];
$scripts = ['assets/js/public-consultation.js', 'assets/js/chatbot.js'];

require __DIR__ . '/includes/partials/head.php';
?>
    <nav class="navbar navbar-expand-lg public-navbar sticky-top" aria-label="Điều hướng chính">
        <div class="container">
            <a class="public-brand" href="consultation.php">
                <span class="public-brand-mark" aria-hidden="true">E</span>
                <span>
                    <strong>EduCare</strong>
                    <small>Language Center</small>
                </span>
            </a>

            <div class="public-nav-links">
                <a href="#coursesSection">Khóa học</a>
                <a class="d-none d-md-inline" href="#supportSection">Tư vấn</a>
                <a class="d-none d-lg-inline" href="#locationSection">Liên hệ</a>
                <a class="btn btn-primary btn-sm" href="customers.php">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline">Quản lý khách hàng</span>
                </a>
            </div>
        </div>
    </nav>

    <main>
        <section class="public-hero">
            <div class="container">
                <div class="row g-5 align-items-start">
                    <div class="col-lg-5 hero-copy">
                        <h1>Học ngoại ngữ theo đúng mục tiêu của bạn.</h1>
                        <p class="hero-intro">
                            EduCare tư vấn lộ trình dựa trên trình độ, thời gian và mục tiêu thực tế của từng học viên.
                        </p>

                        <dl class="hero-facts">
                            <div>
                                <dt>Chi phí tư vấn</dt>
                                <dd>Miễn phí</dd>
                            </div>
                            <div>
                                <dt>Thời gian phản hồi</dt>
                                <dd>Trong ngày</dd>
                            </div>
                            <div>
                                <dt>Hình thức</dt>
                                <dd>Trực tiếp hoặc online</dd>
                            </div>
                        </dl>

                        <p class="hero-contact">
                            Cần trao đổi ngay? Gọi <a href="tel:02412345678">024 1234 5678</a>
                        </p>
                    </div>

                    <div class="col-lg-7">
                        <section class="consultation-form" id="formCard" aria-labelledby="formTitle">
                            <header class="form-heading">
                                <div>
                                    <h2 id="formTitle">Đăng ký tư vấn</h2>
                                    <p>Điền các thông tin cần thiết, tư vấn viên sẽ liên hệ lại với bạn.</p>
                                </div>
                                <span>Khoảng 2 phút</span>
                            </header>

                            <div id="publicAlert" class="alert d-none" role="alert" tabindex="-1"></div>

                            <form id="consultationForm" novalidate>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required" for="fullName">Họ và tên</label>
                                        <input class="form-control" id="fullName" name="full_name" maxlength="100" autocomplete="name" placeholder="Nguyễn Văn An" required>
                                        <div class="invalid-feedback">Vui lòng nhập họ và tên.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="phoneNumber">Số điện thoại</label>
                                        <input class="form-control" type="tel" id="phoneNumber" name="phone_number" autocomplete="tel" placeholder="0912 345 678" pattern="(?:\+84|0)[0-9]{8,10}" required>
                                        <div class="invalid-feedback">Nhập số điện thoại hợp lệ (8-11 chữ số).</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Email</label>
                                        <input class="form-control" type="email" id="email" name="email" autocomplete="email" placeholder="an@example.com">
                                        <div class="invalid-feedback">Email chưa đúng định dạng.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="languageInterest">Ngoại ngữ quan tâm</label>
                                        <select class="form-select" id="languageInterest" name="language_interest" required>
                                            <?php foreach (languageOptions() as $value => $label): ?>
                                                <option value="<?= e($value) ?>"><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="learningGoal">Mục tiêu học</label>
                                        <input class="form-control" id="learningGoal" name="learning_goal" placeholder="IELTS 6.5, giao tiếp công việc..." maxlength="100" required>
                                        <div class="invalid-feedback">Vui lòng nhập mục tiêu mong muốn.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="preferredSchedule">Thời gian phù hợp</label>
                                        <input class="form-control" id="preferredSchedule" name="preferred_schedule" maxlength="100" placeholder="Tối thứ 2-4-6, cuối tuần...">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="learningFormat">Hình thức học</label>
                                        <select class="form-select" id="learningFormat" name="learning_format">
                                            <option value="">Chưa xác định</option>
                                            <?php foreach (learningFormatOptions() as $value => $label): ?>
                                                <option value="<?= e($value) ?>"><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="note">Thông tin thêm</label>
                                        <textarea class="form-control" id="note" name="note" rows="2" maxlength="1000" placeholder="Trình độ hiện tại hoặc nội dung cần hỗ trợ"></textarea>
                                    </div>
                                </div>
                                <input type="hidden" name="source" value="Website">
                                <div class="form-submit-row">
                                    <p>Thông tin chỉ được dùng để liên hệ tư vấn.</p>
                                    <button class="btn btn-primary" id="submitConsultation" type="submit">Gửi đăng ký</button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        </section>

        <section class="public-section courses-section" id="coursesSection">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <h2>Chương trình đang tuyển sinh</h2>
                        <p>Lộ trình được điều chỉnh sau khi đánh giá đầu vào.</p>
                    </div>
                    <a href="#formCard">Nhận tư vấn khóa học</a>
                </div>

                <div class="course-list">
                    <article class="course-item">
                        <span class="course-code">EN</span>
                        <div>
                            <h3>Tiếng Anh</h3>
                            <p>IELTS, TOEIC, giao tiếp và tiếng Anh công việc.</p>
                        </div>
                        <span class="course-level">Cơ bản đến nâng cao</span>
                    </article>
                    <article class="course-item">
                        <span class="course-code">JP</span>
                        <div>
                            <h3>Tiếng Nhật</h3>
                            <p>JLPT N5-N2, giao tiếp và tiếng Nhật doanh nghiệp.</p>
                        </div>
                        <span class="course-level">N5 đến N2</span>
                    </article>
                    <article class="course-item">
                        <span class="course-code">KR</span>
                        <div>
                            <h3>Tiếng Hàn</h3>
                            <p>TOPIK I-II, giao tiếp và tiếng Hàn thương mại.</p>
                        </div>
                        <span class="course-level">Sơ cấp đến trung cấp</span>
                    </article>
                    <article class="course-item">
                        <span class="course-code">CN</span>
                        <div>
                            <h3>Tiếng Trung</h3>
                            <p>Phát âm, giao tiếp và luyện thi HSK.</p>
                        </div>
                        <span class="course-level">HSK 1 đến HSK 5</span>
                    </article>
                </div>
            </div>
        </section>

        <section class="public-section support-section" id="supportSection">
            <div class="container">
                <div class="row g-5">
                    <div class="col-lg-5">
                        <h2>Từ đăng ký đến lớp học</h2>
                        <p class="section-intro">Quy trình ngắn gọn để bạn biết rõ mình sẽ học gì trước khi quyết định nhập học.</p>
                        <ol class="process-list">
                            <li>
                                <strong>Trao đổi nhu cầu</strong>
                                <span>Tư vấn viên xác nhận mục tiêu, lịch học và hình thức phù hợp.</span>
                            </li>
                            <li>
                                <strong>Đánh giá đầu vào</strong>
                                <span>Làm bài kiểm tra hoặc trao đổi trực tiếp với giáo viên.</span>
                            </li>
                            <li>
                                <strong>Nhận lộ trình</strong>
                                <span>Học thử và chọn lớp sau khi đã rõ nội dung, thời gian, học phí.</span>
                            </li>
                        </ol>
                    </div>

                    <div class="col-lg-7">
                        <h2>Câu hỏi thường gặp</h2>
                        <div class="accordion faq-list" id="faqAccordion">
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne" aria-expanded="true" aria-controls="faqOne">Đăng ký tư vấn có mất phí không?</button>
                                </h3>
                                <div id="faqOne" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">Không. Tư vấn lộ trình và kiểm tra đầu vào được thực hiện miễn phí.</div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">Người mới bắt đầu có thể học không?</button>
                                </h3>
                                <div id="faqTwo" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">Có. Trung tâm có lớp từ trình độ nhập môn, bắt đầu với phát âm và kiến thức nền tảng.</div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree" aria-expanded="false" aria-controls="faqThree">Nếu nghỉ học có được học bù không?</button>
                                </h3>
                                <div id="faqThree" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">Tùy chương trình, học viên có thể học bù tại lớp song song hoặc xem lại nội dung buổi học trực tuyến.</div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour" aria-expanded="false" aria-controls="faqFour">Sau bao lâu tôi được liên hệ?</button>
                                </h3>
                                <div id="faqFour" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">Tư vấn viên thường liên hệ trong ngày làm việc qua số điện thoại hoặc Zalo đã đăng ký.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="public-section location-section" id="locationSection" aria-labelledby="locationTitle">
            <div class="container">
                <div class="row g-0 location-layout">
                    <div class="col-lg-4 location-info">
                        <h2 id="locationTitle">Thông tin trung tâm</h2>
                        <address>
                            <strong>EduCare Language Center</strong><br>
                            Khu vực Học viện Công nghệ Bưu chính Viễn thông, Hà Nội
                        </address>
                        <dl>
                            <div><dt>Giờ làm việc</dt><dd>08:00-21:00, Thứ 2-Chủ nhật</dd></div>
                            <div><dt>Điện thoại</dt><dd><a href="tel:02412345678">024 1234 5678</a></dd></div>
                            <div><dt>Cộng đồng</dt><dd><a href="https://www.facebook.com/HocvienPTIT" target="_blank" rel="noopener noreferrer">Facebook Học viện PTIT</a></dd></div>
                        </dl>
                    </div>
                    <div class="col-lg-8 map-frame">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3718.8368381272558!2d105.78336726444036!3d20.981142767582767!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135accdd8a1ad71%3A0xa2f9b16036648187!2zSOG7jWMgdmnhu4duIEPDtG5nIG5naOG7hyBCxrB1IGNow61uaCB2aeG7hW4gdGjDtG5n!5e0!3m2!1svi!2s!4v1793613702485!5m2!1svi!2s" title="Bản đồ vị trí EduCare Language Center" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="public-footer">
        <div class="container">
            <strong>EduCare Language Center</strong>
            <span>© 2026 EduCare. Hệ thống tư vấn và quản lý học viên.</span>
        </div>
    </footer>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
