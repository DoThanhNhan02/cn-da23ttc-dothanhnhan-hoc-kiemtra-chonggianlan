<?php

// src/views/student/course-detail.php
require_once '../../includes/auth.php';
require_once '../../config/database.php';
require_once '../../includes/header.php';

$course_id = (int) ($_GET['id'] ?? 0);

// Lấy thông tin video bài giảng từ VideoBaiGiang
$stmt = $conn->prepare("SELECT * FROM VideoBaiGiang WHERE MaKhoaHoc = :id ORDER BY ThuTu ASC, MaVideo ASC");
$stmt->execute(['id' => $course_id]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

function getYoutubeEmbedUrl(string $url): ?string {
    $url = trim($url);
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([A-Za-z0-9_-]{6,})/', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[1];
    }
    return null;
}

$videoSrc = $lecture['DuongDanVideo'] ?? '';
$youtubeEmbed = $videoSrc !== '' ? getYoutubeEmbedUrl($videoSrc) : null;
?>

<div class="row">
    <div class="col-md-8">
        <h3 class="mb-3">Bài giảng Video</h3>
        <?php if ($lecture): ?>
            <div class="ratio ratio-16x9 mb-3 shadow rounded">
                <?php if ($youtubeEmbed): ?>
                    <iframe
                        src="<?= htmlspecialchars($youtubeEmbed) ?>"
                        title="<?= htmlspecialchars($lecture['TieuDe']) ?>"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen>
                    </iframe>
                <?php else: ?>
                    <?php
                    $localSrc = (str_starts_with($videoSrc, 'http') || str_starts_with($videoSrc, '/'))
                        ? $videoSrc
                        : '../uploads/videos/' . ltrim($videoSrc, '/');
                    ?>
                    <video id="lectureVideo" controls controlsList="nodownload">
                        <source src="<?= htmlspecialchars($localSrc) ?>" type="video/mp4">
                    </video>
                <?php endif; ?>
            </div>
            <h4><?= htmlspecialchars($lecture['TieuDe']) ?></h4>
            <?php if (!empty($lecture['MoTa'])): ?>
                <p class="text-muted"><?= nl2br(htmlspecialchars($lecture['MoTa'])) ?></p>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-warning">Khóa học này chưa có bài giảng video nào.</div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Kiểm tra & Chứng chỉ</h5>
                <!-- LIÊN KẾT ĐẾN TRANG LÀM BÀI THI -->
                <a href="take-exam.php?course_id=<?= $course_id ?>" class="btn btn-warning w-100 fw-bold mb-3 py-2">BẮT ĐẦU BÀI THI</a>
            </div>
        </div>
    </div>
</div>

<!-- KHUNG THẢO LUẬN / HỎI ĐÁP GIỮA GIẢNG VIÊN VÀ SINH VIÊN -->
<div class="row mt-4">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="fw-bold mb-3">💬 Thảo luận & Hỏi đáp bài giảng</h5>

                <!-- Form gửi bình luận/câu hỏi -->
                <form action="send-comment.php" method="POST" class="mb-4">
                    <input type="hidden" name="course_id" value="<?= $course_id ?>">
                    <div class="mb-2">
                        <textarea name="noi_dung" class="form-control" rows="2" placeholder="Nhập câu hỏi hoặc ý kiến thảo luận..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Gửi bình luận</button>
                </form>

                <!-- Hiển thị danh sách bình luận từ CSDL -->
                <?php
                $stmtTL = $conn->prepare("SELECT t.*, n.HoTen, n.VaiTro FROM ThaoLuan t JOIN NguoiDung n ON t.MaNguoiDung = n.MaNguoiDung WHERE t.MaKhoaHoc = :cid ORDER BY t.NgayGui DESC");
                $stmtTL->execute(['cid' => $course_id]);
                $comments = $stmtTL->fetchAll();
                ?>

                <?php foreach ($comments as $cmt): ?>
                    <div class="border-bottom pb-2 mb-2">
                        <small class="fw-bold text-<?= $cmt['VaiTro'] === 'GiangVien' ? 'danger' : 'primary' ?>">
                            <?= htmlspecialchars($cmt['HoTen']) ?> (<?= $cmt['VaiTro'] === 'GiangVien' ? 'Giảng viên' : 'Học viên' ?>):
                        </small>
                        <p class="mb-0 text-dark"><?= htmlspecialchars($cmt['NoiDung']) ?></p>
                        <small class="text-muted" style="font-size: 11px;"><?= $cmt['NgayGui'] ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<!-- LIÊN KẾT FILE JAVASCRIPT XỬ LÝ CHẶN TUA VIDEO -->
<script src="../assets/js/video-player.js"></script>

<?php require_once '../../includes/footer.php'; ?>