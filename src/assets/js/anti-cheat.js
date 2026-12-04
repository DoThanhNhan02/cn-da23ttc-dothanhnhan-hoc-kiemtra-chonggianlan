let violationCount = 0;
let isSubmitting = false;
let isAlertShowing = false;

const examForm = document.getElementById('examForm');
if (examForm) {
    examForm.addEventListener('submit', () => {
        isSubmitting = true;
    });
}

// 1. Giám sát sự kiện chuyển tab / ẩn trang
document.addEventListener('visibilitychange', () => {
    if (isSubmitting || isAlertShowing) return;

    if (document.hidden) {
        violationCount++;

        // Cập nhật số lần vi phạm vào ô hidden input trong form thi
        const violationsInput = document.getElementById('violationsInput');
        if (violationsInput) {
            violationsInput.value = violationCount;
        }

        isAlertShowing = true;
        alert(`CẢNH BÁO: Bạn vừa rời khỏi màn hình thi!\nSố lần vi phạm: ${violationCount}/3`);
        isAlertShowing = false;

        // Nếu vượt quá 3 lần vi phạm -> Tự động nộp bài ngay lập tức
        if (violationCount >= 3 && examForm) {
            isSubmitting = true;
            isAlertShowing = true;
            alert('Bạn đã vi phạm quá 3 lần. Hệ thống tự động nộp bài thi!');
            isAlertShowing = false;
            examForm.submit();
        }
    }
});

// 2. Chặn click chuột phải (chống copy câu hỏi)
document.addEventListener('contextmenu', e => e.preventDefault());

// 3. Chặn phím tắt Copy/Paste/Cut và phím F12 (Inspect)
document.addEventListener('keydown', e => {
    if (e.ctrlKey && (e.key === 'c' || e.key === 'v' || e.key === 'x' || e.key === 'u')) {
        e.preventDefault();
    }
    if (e.key === 'F12') {
        e.preventDefault();
    }
});