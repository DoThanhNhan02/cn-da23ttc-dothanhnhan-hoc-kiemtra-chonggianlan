// src/assets/js/video-player.js

document.addEventListener("DOMContentLoaded", function() {
    const video = document.getElementById("lectureVideo");
    if (!video) return;

    let maxTimeWatched = 0;

    // Theo dõi thời lượng xem video hợp lệ
    video.addEventListener("timeupdate", function() {
        if (!video.seeking) {
            if (video.currentTime > maxTimeWatched) {
                maxTimeWatched = video.currentTime;
            }
        }
    });

    // CHẶN HÀNH VI TUA NẾU VƯỢT QUÁ THỜI GIAN ĐÃ XEM
    video.addEventListener("seeking", function() {
        if (video.currentTime > maxTimeWatched) {
            video.currentTime = maxTimeWatched; // Kéo ngược lại điểm cũ
            alert("Bạn không thể tua qua đoạn video bài giảng chưa học!");
        }
    });

    // KHI XEM HẾT 100% BÀI GIẢNG
    video.addEventListener("ended", function() {
        alert("🎉 Chúc mừng bạn đã hoàn thành 100% bài giảng video!");
        
        // Mở khóa nút Tải chứng chỉ PDF trên trang course-detail.php
        let btnCert = document.getElementById("btnExportCert");
        if (btnCert) {
            btnCert.classList.remove("disabled");
        }
    });
});