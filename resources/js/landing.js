document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const themeToggle = document.querySelector('[data-theme-toggle]');
    const storageKey = 'lt1-theme';
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

    const setToggleLabel = (theme) => {
        if (!themeToggle) {
            return;
        }

        const label = theme === 'dark' ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối';
        themeToggle.setAttribute('aria-label', label);
    };

    const applyTheme = (theme, persist = false) => {
        if (!body) {
            return;
        }

        body.dataset.theme = theme;
        setToggleLabel(theme);
        themeToggle?.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');

        if (persist) {
            try {
                window.localStorage.setItem(storageKey, theme);
            } catch (error) {
                console.warn('Không thể lưu chế độ giao diện:', error);
            }
        }
    };

    const storedTheme = (() => {
        try {
            return window.localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    })();

    const initialTheme = storedTheme || (prefersDark.matches ? 'dark' : 'light');
    applyTheme(initialTheme, Boolean(storedTheme));

    themeToggle?.addEventListener('click', () => {
        const nextTheme = body.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme, true);
    });

    const handleSystemThemeChange = (event) => {
        const hasStoredPreference = (() => {
            try {
                return Boolean(window.localStorage.getItem(storageKey));
            } catch (error) {
                return false;
            }
        })();

        if (!hasStoredPreference) {
            applyTheme(event.matches ? 'dark' : 'light');
        }
    };

    if (typeof prefersDark.addEventListener === 'function') {
        prefersDark.addEventListener('change', handleSystemThemeChange);
    } else if (typeof prefersDark.addListener === 'function') {
        prefersDark.addListener(handleSystemThemeChange);
    }

    // ================================
    // Teacher Glassmorphism Modal
    // ================================

    const teacherData = {
        1: {
            name: 'Thầy Võ Hữu Lê Trung',
            title: 'Giáo viên Chuyên Toán - THPT Chuyên Lê Hồng Phong',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-1.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Võ Hữu Lê Trung tốt nghiệp Đại học Sư phạm TPHCM và hiện đang giảng dạy Chuyên Toán tại Trường THPT Chuyên Lê Hồng Phong - ngôi trường danh giá hàng đầu TP.HCM.</p>
                <p>Với kinh nghiệm nhiều năm huấn luyện học sinh đạt thành tích xuất sắc trong các kỳ thi HSG Quốc Gia, Olympic 30/4, và HSG TPHCM, thầy đã giúp hàng trăm học sinh đậu vào các trường Đại học top đầu như Y Dược, Bách Khoa, Ngoại thương...</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Á Khoa chuyên Toán</strong> Kỳ thi Tuyển sinh 10 TPHCM năm 2012</li>
                    <li><strong>Á Khoa</strong> Kỳ thi Chọn Đội tuyển HSG TPHCM năm 2014</li>
                    <li><strong>Huy chương Vàng</strong> Olympic 30/4 môn Toán</li>
                    <li>Nhiều năm liền có học sinh đạt thành tích tốt trong HSG Quốc Gia và Olympic 30/4</li>
                    <li>Nhiều học sinh đậu vào các trường ĐH top đầu (Y Dược, Bách Khoa, Ngoại thương...)</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 2:</strong> 17:30 - 19:30 (Lớp 11T SỐ), 19:30 - 21:15 (Lớp 10T2 SỐ)</p>
                <p><strong>Thứ 3:</strong> 17:30 - 19:30 (Lớp 11T SỐ), 19:30 - 21:15 (Lớp 10T SỐ)</p>
                <p><strong>Thứ 4:</strong> 17:30 - 19:30 (Lớp 9T SỐ), 19:30 - 21:15 (Lớp 9T SỐ)</p>
                <p><strong>Thứ 5:</strong> 17:30 - 19:30 (Lớp 12T SỐ), 19:30 - 21:15 (Lớp 12T SỐ)</p>
                <p><strong>Thứ 6:</strong> 17:30 - 19:30 (Lớp 12T SỐ), 19:30 - 21:15 (Lớp 11T SỐ)</p>
                <p><strong>Thứ 7:</strong> 17:30 - 19:30 (Lớp 10T-NC SỐ)</p>
                <p><strong>Chủ Nhật:</strong> Sáng 8:30 - 11:30 (Lớp 9TC), Chiều 14:00 - 17:00 (Lớp 10TC, 8TC)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        2: {
            name: 'Cô Lê Nguyễn Uyên Phương',
            title: 'Giáo viên Toán học - Trường Thực hành ĐHSP',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-2.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Cô Lê Nguyễn Uyên Phương tốt nghiệp loại Xuất sắc Đại học Sư phạm TPHCM và hiện đang giảng dạy tại Trường Trung học Thực hành Đại học Sư Phạm.</p>
                <p>Với phong cách giảng dạy đổi mới sáng tạo, cô chuyên xây dựng các hoạt động thực hành trải nghiệm theo định hướng nghề nghiệp, giúp học sinh không chỉ học tốt Toán mà còn hiểu được ứng dụng thực tế của môn học trong cuộc sống.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Giải Nhất</strong> cuộc thi "Xây dựng hoạt động thực hành trải nghiệm môn Toán theo định hướng nghề nghiệp"</li>
                    <li><strong>Giải Nhì</strong> Hội thi Rèn luyện nghiệp vụ sư phạm Khoa Toán – Tin học năm 2023-2024</li>
                    <li>Tốt nghiệp loại Xuất sắc Đại học Sư phạm TPHCM</li>
                    <li>Có kinh nghiệm giảng dạy học sinh đạt kết quả tốt trong các kỳ thi THPTQG</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 2:</strong> 17:30 - 19:30 (Lớp 10T HÌNH), 19:30 - 21:15 (Lớp 11T HÌNH)</p>
                <p><strong>Thứ 4:</strong> 17:30 - 19:30 (Lớp 12T2), 19:30 - 21:15 (Lớp 12T2)</p>
                <p><strong>Thứ 6:</strong> 17:30 - 19:30 (Lớp 11T HÌNH)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        3: {
            name: 'Thầy Trần Nhật Quang',
            title: 'Giáo viên Chuyên Toán - Nghiên cứu sinh ĐHSP',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-3.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Trần Nhật Quang là nghiên cứu sinh tại Đại học Sư phạm TP.HCM với nền tảng học thuật vững chắc. Thầy có kinh nghiệm ôn thi tuyển sinh 10 vào các trường chuyên ở TP.HCM và đã từng hỗ trợ đội tuyển Toán của trường THPT Chuyên Hùng Vương, Gia Lai.</p>
                <p>Với thành tích Thủ khoa chuyên Toán tỉnh Gia Lai và nhiều giải thưởng Olympic Toán sinh viên, thầy luôn truyền cảm hứng và đam mê Toán học cho học sinh.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Thủ khoa chuyên Toán</strong> tỉnh Gia Lai năm học 2018-2019</li>
                    <li><strong>Huy chương Bạc</strong> Olympic Toán sinh viên toàn quốc môn Giải tích (2023, 2024)</li>
                    <li>Nghiên cứu sinh Đại học Sư phạm TP.HCM</li>
                    <li>Hỗ trợ đội tuyển Toán THPT Chuyên Hùng Vương, Gia Lai</li>
                    <li>Kinh nghiệm ôn thi tuyển sinh 10 các trường chuyên TP.HCM</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 6:</strong> 19:30 - 21:15 (Lớp 12T SỐ)</p>
                <p><strong>Chủ Nhật:</strong> Sáng 8:30 - 11:30 (Lớp 9TC), Chiều 14:00 - 17:00 (Lớp 10TC)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        4: {
            name: 'Thầy Hà Văn Phước',
            title: 'Giáo viên Chuyên Sinh - Giải Ba HSG Quốc Gia',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-4.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Hà Văn Phước tốt nghiệp loại Giỏi Đại học Sư phạm TPHCM với thành tích xuất sắc 10 điểm tuyệt đối môn Sinh kỳ thi THPT Quốc Gia năm 2020.</p>
                <p>Thầy đã giúp nhiều học sinh đỗ vào các trường chuyên và trường Y Dược top đầu. Với đam mê nghiên cứu khoa học và phương pháp giảng dạy hiệu quả, thầy là lựa chọn hàng đầu cho học sinh theo đuổi ngành Y và các ngành Khoa học Tự nhiên.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>10 điểm tuyệt đối</strong> môn Sinh kỳ thi THPT Quốc Gia năm 2020</li>
                    <li><strong>Giải Ba</strong> HSG Quốc gia môn Sinh học năm 2019</li>
                    <li><strong>Giải Ba</strong> Olympic Sinh học Sinh viên Việt Nam 2022</li>
                    <li><strong>Giải Ba</strong> NCKH chuyên ngành Sinh lý học người và động vật</li>
                    <li><strong>Giải Nhất, Nhì</strong> nghiệp vụ sư phạm</li>
                    <li>Nhiều năm liền có học sinh đỗ vào trường Y Dược và các trường chuyên top đầu</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 2:</strong> 17:30 - 19:30 (Lớp 9 SINH), 19:30 - 21:15 (Lớp 9 SINH)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        5: {
            name: 'Thầy Nguyễn Gia Bảo',
            title: 'Giáo viên Toán học - Trường THCS Colette',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-1.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Nguyễn Gia Bảo tốt nghiệp loại Xuất sắc Đại học Sư phạm TPHCM và hiện đang giảng dạy tại Trường THCS Colette với hơn 5 năm kinh nghiệm.</p>
                <p>Thầy chuyên sâu về giảng dạy Toán THCS, với phương pháp xây dựng nền tảng vững chắc giúp học sinh tự tin bước vào cấp THPT. Thầy đặc biệt quan tâm đến việc phát triển tư duy logic và khả năng giải quyết vấn đề cho học sinh.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Giải Nhất</strong> Olympic Toán sinh viên toàn quốc (2018, 2019)</li>
                    <li><strong>Giải Nhì</strong> HSG Toán cấp thành phố</li>
                    <li><strong>Giải Ba</strong> Olympic Toán sinh viên toàn quốc (2017)</li>
                    <li>Tốt nghiệp loại Xuất sắc Đại học Sư phạm TPHCM</li>
                    <li>Trên 5 năm kinh nghiệm giảng dạy trường THCS</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 2:</strong> 17:30 - 19:30 (Lớp 8T2), 19:30 - 21:15 (Lớp 8T2)</p>
                <p><strong>Thứ 3:</strong> 17:30 - 19:30 (Lớp 7T)</p>
                <p><strong>Thứ 4:</strong> 17:30 - 19:30 (Lớp 8T1)</p>
                <p><strong>Thứ 5:</strong> 17:30 - 19:30 (Lớp 7T1)</p>
                <p><strong>Thứ 6:</strong> 17:30 - 19:30 (Lớp 8T1)</p>
                <p><strong>Chủ Nhật:</strong> Sáng 8:30 - 11:30 (Lớp 9TC), Chiều 14:00 - 17:00 (Lớp 8TC)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        6: {
            name: 'Thầy Nguyễn Sĩ Đạt',
            title: 'Giáo viên Toán học - Trường Thực hành ĐHSP',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-2.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Nguyễn Sĩ Đạt tốt nghiệp Đại học Sư phạm TPHCM và hiện đang giảng dạy tại Trường Trung học Thực hành ĐHSP TPHCM với hơn 4 năm kinh nghiệm giảng dạy THPT.</p>
                <p>Thầy được công nhận là "Giáo viên dạy Giỏi Cấp Trường" và đã nhiều năm liền có học sinh đạt thành tích tốt trong kỳ thi HSG Quốc Gia. Phong cách giảng dạy của thầy rõ ràng, logic và luôn tạo động lực học tập cho học sinh.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Giáo viên dạy Giỏi</strong> Cấp Trường</li>
                    <li><strong>Giải Nhì</strong> HSG Toán cấp tỉnh</li>
                    <li>Trên 4 năm kinh nghiệm giảng dạy trường THPT</li>
                    <li>Nhiều năm liền có học sinh đạt thành tích tốt trong kỳ thi HSG Quốc Gia</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 3:</strong> 17:30 - 19:30 (Lớp 12T1), 19:30 - 21:15 (Lớp 12T1)</p>
                <p><strong>Thứ 5:</strong> 17:30 - 19:30 (Lớp 11T HÌNH), 19:30 - 21:15 (Lớp 10T HÌNH)</p>
                <p><strong>Thứ 7:</strong> 17:30 - 19:30 (Lớp 12T HÌNH), 19:30 - 21:15 (Lớp 10T-NC HÌNH)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        7: {
            name: 'Cô Định Thị Kiều Oanh',
            title: 'Giáo viên Vật Lý - THPT Nguyễn Du',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-3.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Cô Định Thị Kiều Oanh tốt nghiệp loại Giỏi Đại học Sư phạm TPHCM và hiện đang giảng dạy tại THPT Nguyễn Du. Cô có nhiều năm kinh nghiệm giảng dạy học sinh các trường chuyên như Lê Hồng Phong, Bùi Thị Xuân...</p>
                <p>Với thành tích Thủ khoa Kỳ thi Viên chức tại Sở giáo dục đào tạo TPHCM năm 2021, cô được đánh giá cao về năng lực chuyên môn và kỹ năng sư phạm.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Thủ khoa</strong> Kỳ thi Viên chức Sở giáo dục đào tạo TPHCM (2021)</li>
                    <li>Tốt nghiệp loại Giỏi Đại học Sư phạm TPHCM</li>
                    <li>Nhiều năm giảng dạy học sinh các trường chuyên (Lê Hồng Phong, Bùi Thị Xuân...)</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 4:</strong> 17:30 - 19:30 (Lớp 11 LÝ), 19:30 - 21:15 (Lớp 11 LÝ)</p>
                <p><strong>Thứ 6:</strong> 17:30 - 19:30 (Lớp 10 LÝ), 19:30 - 21:15 (Lớp 10 LÝ 1)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        8: {
            name: 'Cô Nguyễn Tường Vy',
            title: 'Giáo viên Toán học - THPT Gò Vấp',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-4.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Cô Nguyễn Tường Vy tốt nghiệp loại Xuất Sắc Đại học Sư phạm TPHCM và hiện đang giảng dạy tại Trường THPT Gò Vấp. Cô có kinh nghiệm giảng dạy học sinh đạt kết quả tốt trong các kỳ thi THPTQG.</p>
                <p>Với nhiều thành tích xuất sắc trong các kỳ thi Olympic Toán và HSG, cô mang đến phương pháp học tập hiệu quả, giúp học sinh không chỉ đạt điểm cao mà còn hiểu sâu bản chất của Toán học.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>Huy chương Vàng</strong> Olympic 30/04 TPHCM năm 2017</li>
                    <li><strong>Huy chương Bạc</strong> môn Toán trại hè phương Nam lần thứ V năm 2018</li>
                    <li><strong>Giải Nhất</strong> HSG vòng tỉnh Kiên Giang (máy tính CASIO) năm 2019</li>
                    <li><strong>Giải Ba</strong> Olympic giải toán bằng tiếng Anh vòng tỉnh Kiên Giang năm 2017</li>
                    <li>Tốt nghiệp loại Xuất Sắc Đại học Sư phạm TPHCM</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 2:</strong> 17:30 - 19:30 (Lớp 9T HÌNH), 19:30 - 21:15 (Lớp 9T HÌNH)</p>
                <p><strong>Thứ 6:</strong> 17:30 - 19:30 (Lớp 9T HÌNH)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        9: {
            name: 'Cô Trần Thị Thúy Vy',
            title: 'Giáo viên Hóa học - Nghiên cứu sinh ĐHSP',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-1.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Cô Trần Thị Thúy Vy tốt nghiệp loại Giỏi Đại học Sư phạm TPHCM và hiện đang là nghiên cứu sinh tại Đại học Sư Phạm TPHCM, tiếp tục nghiên cứu chuyên sâu về Hóa học.</p>
                <p>Cô có nhiều năm kinh nghiệm giảng dạy học sinh thi đậu vào các trường ĐH Y Dược, Bách Khoa và các trường top đầu. Cô cũng có kinh nghiệm luyện thi HSG Hóa lớp 9 và lớp 10, giúp học sinh đạt thành tích cao trong các kỳ thi.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li>Tốt nghiệp loại Giỏi Đại học Sư phạm TPHCM</li>
                    <li>Đang là Nghiên cứu sinh tại Đại học Sư Phạm TPHCM</li>
                    <li>Nhiều năm kinh nghiệm giảng dạy học sinh thi đậu vào ĐH Y Dược, Bách Khoa...</li>
                    <li>Có kinh nghiệm luyện thi HSG Hóa lớp 9 và lớp 10</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 3:</strong> 17:30 - 19:30 (Lớp 10 HÓA 1), 19:30 - 21:15 (Lớp 11 HÓA)</p>
                <p><strong>Thứ 5:</strong> 17:30 - 19:30 (Lớp 10 HÓA), 19:30 - 21:15 (Lớp 11 HÓA)</p>
                <p><strong>Chủ Nhật:</strong> Chiều 14:00 - 17:00 (Lớp 10 Hóa 2)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        },
        10: {
            name: 'Thầy Chou Kiệt Hoàng',
            title: 'Giáo viên Ngữ Văn - Nghiên cứu sinh ĐHSP',
            rating: '5.0',
            avatar: 'assets/images/teachers/teacher-2.svg',
            bio: `
                <h4>Giới thiệu</h4>
                <p>Thầy Chou Kiệt Hoàng tốt nghiệp loại Giỏi Đại học Sư phạm TP.HCM và hiện đang là nghiên cứu sinh tại Đại học Sư phạm TP.HCM, tiếp tục nghiên cứu chuyên sâu về Ngữ văn.</p>
                <p>Thầy chuyên luyện thi Tuyển Sinh 10, trang bị chiến lược và kỹ năng giúp học sinh tự tin vượt điểm 9+. Với phương pháp giảng dạy độc đáo và hiệu quả, thầy đã giúp nhiều học sinh đạt điểm cao trong các kỳ thi quan trọng.</p>
            `,
            achievements: `
                <h4>Thành tích nổi bật</h4>
                <ul>
                    <li><strong>HSG Ngữ Văn</strong> cấp thành phố năm 2018</li>
                    <li><strong>Huy Chương Đồng</strong> Olympic 30/4 năm 2017</li>
                    <li>Tốt nghiệp loại Giỏi Đại học Sư phạm TP.HCM</li>
                    <li>Nghiên cứu sinh tại Đại học Sư phạm TP.HCM</li>
                    <li>Chuyên luyện thi Tuyển Sinh 10, giúp học sinh đạt điểm 9+</li>
                </ul>
            `,
            schedule: `
                <h4>Lịch dạy</h4>
                <p><strong>Thứ 7:</strong> 17:30 - 19:30 (Lớp 8 VĂN), 19:30 - 21:15 (Lớp 8 VĂN)</p>
                <p><strong>Chủ Nhật:</strong> Chiều 14:00 - 17:00 (Lớp 9 VĂN)</p>
                <p style="margin-top: 1.5rem; padding: 1rem; background: rgba(56, 189, 248, 0.1); border-radius: 12px; border-left: 3px solid var(--landing-primary);">
                    <strong>📞 Liên hệ đăng ký:</strong> 0799 468 281 | 0907 090 552
                </p>
            `
        }
    };

    const modal = document.querySelector('[data-modal]');
    const modalBackdrop = modal?.querySelector('.teacher-modal__backdrop');
    const modalClose = modal?.querySelector('.teacher-modal__close');
    const modalAvatar = modal?.querySelector('.teacher-modal__avatar img');
    const modalName = modal?.querySelector('.teacher-modal__name');
    const modalTitle = modal?.querySelector('.teacher-modal__title');
    const modalRating = modal?.querySelector('.teacher-modal__rating span');
    const modalTabs = modal?.querySelectorAll('.teacher-modal__tab');
    const modalPanels = modal?.querySelectorAll('.teacher-modal__panel');

    const openModal = (teacherId) => {
        const data = teacherData[teacherId];
        if (!data || !modal) return;

        // Populate modal content
        if (modalAvatar) {
            modalAvatar.src = data.avatar;
            modalAvatar.alt = data.name;
        }
        if (modalName) modalName.textContent = data.name;
        if (modalTitle) modalTitle.textContent = data.title;
        if (modalRating) modalRating.textContent = data.rating;

        // Set panel content
        const panels = Array.from(modalPanels);
        if (panels[0]) panels[0].innerHTML = data.bio;
        if (panels[1]) panels[1].innerHTML = data.achievements;
        if (panels[2]) panels[2].innerHTML = data.schedule;

        // Reset tabs
        modalTabs?.forEach((tab, index) => {
            tab.classList.toggle('teacher-modal__tab--active', index === 0);
        });

        panels.forEach((panel, index) => {
            panel.classList.toggle('teacher-modal__panel--active', index === 0);
        });

        // Show modal
        modal.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';

        // Focus trap
        setTimeout(() => modalClose?.focus(), 100);
    };

    const closeModal = () => {
        if (!modal) return;

        modal.setAttribute('hidden', '');
        document.body.style.overflow = '';
    };

    // Event listeners for cards
    const teacherCards = document.querySelectorAll('.teacher-glass-card');
    teacherCards.forEach((card) => {
        const teacherId = card.dataset.teacher;

        card.addEventListener('click', () => openModal(teacherId));
        
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openModal(teacherId);
            }
        });
    });

    // Close modal
    modalClose?.addEventListener('click', closeModal);
    modalBackdrop?.addEventListener('click', closeModal);

    // ESC key to close
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hasAttribute('hidden')) {
            closeModal();
        }
    });

    // Tab navigation
    modalTabs?.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            modalTabs.forEach((t) => t.classList.remove('teacher-modal__tab--active'));
            modalPanels?.forEach((p) => p.classList.remove('teacher-modal__panel--active'));

            tab.classList.add('teacher-modal__tab--active');
            modalPanels[index]?.classList.add('teacher-modal__panel--active');
        });
    });
});
