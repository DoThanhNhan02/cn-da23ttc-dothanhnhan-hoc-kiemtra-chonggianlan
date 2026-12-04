-- =========================================================
-- DATABASE: ELEARNING SYSTEM
-- SQL SERVER
-- =========================================================

IF DB_ID(N'ElearningDB') IS NULL
BEGIN
    CREATE DATABASE ElearningDB;
END
GO

USE ElearningDB;
GO

-- =========================================================
-- 1. NGUOI DUNG
-- =========================================================

IF OBJECT_ID(N'dbo.NguoiDung', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.NguoiDung (
        MaNguoiDung INT IDENTITY(1,1) PRIMARY KEY,
        HoTen NVARCHAR(100) NOT NULL,
        Email VARCHAR(150) NOT NULL UNIQUE,
        MatKhau VARCHAR(255) NOT NULL,
        VaiTro NVARCHAR(20) NOT NULL
            CONSTRAINT DF_NguoiDung_VaiTro DEFAULT N'HocVien',
        NgayTao DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT CK_NguoiDung_VaiTro
            CHECK (VaiTro IN (N'Admin', N'GiangVien', N'HocVien'))
    );
END
GO  

-- =========================================================
-- 2. KHOA HOC
-- =========================================================

IF OBJECT_ID(N'dbo.KhoaHoc', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.KhoaHoc (
        MaKhoaHoc INT IDENTITY(1,1) PRIMARY KEY,
        TenKhoaHoc NVARCHAR(200) NOT NULL,
        MoTa NVARCHAR(MAX),
        MaGiangVien INT NOT NULL,
        NgayTao DATETIME2 DEFAULT SYSDATETIME(),
        TrangThai NVARCHAR(20) DEFAULT N'HoatDong',

        CONSTRAINT FK_KhoaHoc_NguoiDung
            FOREIGN KEY (MaGiangVien)
            REFERENCES dbo.NguoiDung(MaNguoiDung),

        CONSTRAINT CK_KhoaHoc_TrangThai
            CHECK (TrangThai IN (N'HoatDong', N'An'))
    );
END
GO

-- =========================================================
-- 3. BAI GIANG VIDEO
-- =========================================================

IF OBJECT_ID(N'dbo.BaiGiang', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.BaiGiang (
        MaBaiGiang INT IDENTITY(1,1) PRIMARY KEY,
        MaKhoaHoc INT NOT NULL,
        TieuDe NVARCHAR(200) NOT NULL,
        MoTa NVARCHAR(MAX),
        DuongDanVideo VARCHAR(500) NOT NULL,
        ThuTu INT DEFAULT 1,
        NgayTao DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_BaiGiang_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc)
            ON DELETE CASCADE
    );
END
GO

-- =========================================================
-- 4. DANG KY KHOA HOC
-- =========================================================

IF OBJECT_ID(N'dbo.DangKyKhoaHoc', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.DangKyKhoaHoc (
        MaDangKy INT IDENTITY(1,1) PRIMARY KEY,
        MaHocVien INT NOT NULL,
        MaKhoaHoc INT NOT NULL,
        NgayDangKy DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_DangKy_NguoiDung
            FOREIGN KEY (MaHocVien)
            REFERENCES dbo.NguoiDung(MaNguoiDung),

        CONSTRAINT FK_DangKy_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc),

        CONSTRAINT UQ_DangKy UNIQUE (MaHocVien, MaKhoaHoc)
    );
END
GO

-- =========================================================
-- 5. TIEN DO HOC TAP
-- =========================================================

IF OBJECT_ID(N'dbo.TienDoHocTap', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.TienDoHocTap (
        MaTienDo INT IDENTITY(1,1) PRIMARY KEY,
        MaHocVien INT NOT NULL,
        MaBaiGiang INT NOT NULL,
        ThoiGianDaXem INT DEFAULT 0,
        DaHoanThanh BIT DEFAULT 0,
        NgayCapNhat DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_TienDo_NguoiDung
            FOREIGN KEY (MaHocVien)
            REFERENCES dbo.NguoiDung(MaNguoiDung),

        CONSTRAINT FK_TienDo_BaiGiang
            FOREIGN KEY (MaBaiGiang)
            REFERENCES dbo.BaiGiang(MaBaiGiang),

        CONSTRAINT UQ_TienDo UNIQUE (MaHocVien, MaBaiGiang)
    );
END
GO

-- =========================================================
-- 6. NGAN HANG CAU HOI
-- =========================================================

IF OBJECT_ID(N'dbo.NganHangCauHoi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.NganHangCauHoi (
        MaCauHoi INT IDENTITY(1,1) PRIMARY KEY,
        MaKhoaHoc INT NOT NULL,
        NoiDung NVARCHAR(MAX) NOT NULL,
        LoaiCauHoi VARCHAR(20) DEFAULT 'TracNghiem',
        DapAnA NVARCHAR(MAX),
        DapAnB NVARCHAR(MAX),
        DapAnC NVARCHAR(MAX),
        DapAnD NVARCHAR(MAX),
        DapAnDung VARCHAR(5),
        Diem FLOAT DEFAULT 1,

        CONSTRAINT FK_CauHoi_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc)
            ON DELETE CASCADE,

        CONSTRAINT CK_CauHoi_Loai
            CHECK (LoaiCauHoi IN ('TracNghiem', 'TuLuan'))
    );
END
GO

-- =========================================================
-- 7. BAI THI
-- =========================================================

IF OBJECT_ID(N'dbo.BaiThi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.BaiThi (
        MaBaiThi INT IDENTITY(1,1) PRIMARY KEY,
        MaKhoaHoc INT NOT NULL,
        TieuDe NVARCHAR(200) NOT NULL,
        ThoiGianLamBai INT NOT NULL,
        SoLuongCauHoi INT DEFAULT 0,
        NgayTao DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_BaiThi_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc)
            ON DELETE CASCADE,

        CONSTRAINT CK_BaiThi_ThoiGian
            CHECK (ThoiGianLamBai > 0)
    );
END
GO

-- =========================================================
-- 8. LIEN KET BAI THI VA CAU HOI
-- =========================================================

IF OBJECT_ID(N'dbo.BaiThi_CauHoi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.BaiThi_CauHoi (
        MaBaiThi INT NOT NULL,
        MaCauHoi INT NOT NULL,

        CONSTRAINT PK_BaiThi_CauHoi
            PRIMARY KEY (MaBaiThi, MaCauHoi),

        CONSTRAINT FK_BTCauHoi_BaiThi
            FOREIGN KEY (MaBaiThi)
            REFERENCES dbo.BaiThi(MaBaiThi)
            ON DELETE CASCADE,

        CONSTRAINT FK_BTCauHoi_CauHoi
            FOREIGN KEY (MaCauHoi)
            REFERENCES dbo.NganHangCauHoi(MaCauHoi)
    );
END
GO

-- =========================================================
-- 9. KET QUA THI / LICH SU LAM BAI
-- =========================================================

IF OBJECT_ID(N'dbo.KetQuaThi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.KetQuaThi (
        MaKetQua INT IDENTITY(1,1) PRIMARY KEY,
        MaBaiThi INT NOT NULL,
        MaHocVien INT NOT NULL,
        DiemSo FLOAT DEFAULT 0,
        SoLanViPham INT DEFAULT 0,
        TrangThai NVARCHAR(30) DEFAULT N'DangLam',
        ThoiGianBatDau DATETIME2 DEFAULT SYSDATETIME(),
        ThoiGianNop DATETIME2 NULL,

        CONSTRAINT FK_KetQua_BaiThi
            FOREIGN KEY (MaBaiThi)
            REFERENCES dbo.BaiThi(MaBaiThi),

        CONSTRAINT FK_KetQua_HocVien
            FOREIGN KEY (MaHocVien)
            REFERENCES dbo.NguoiDung(MaNguoiDung),

        CONSTRAINT CK_KetQua_TrangThai
            CHECK (TrangThai IN (N'DangLam', N'DaNop', N'DaCham'))
    );
END
GO

-- =========================================================
-- 10. CAU TRA LOI CUA HOC VIEN
-- =========================================================

IF OBJECT_ID(N'dbo.CauTraLoi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.CauTraLoi (
        MaTraLoi INT IDENTITY(1,1) PRIMARY KEY,
        MaKetQua INT NOT NULL,
        MaCauHoi INT NOT NULL,
        NoiDungTraLoi NVARCHAR(MAX),
        DiemDatDuoc FLOAT DEFAULT 0,
        NhanXet NVARCHAR(MAX),
        NgayCapNhat DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_TraLoi_KetQua
            FOREIGN KEY (MaKetQua)
            REFERENCES dbo.KetQuaThi(MaKetQua)
            ON DELETE CASCADE,

        CONSTRAINT FK_TraLoi_CauHoi
            FOREIGN KEY (MaCauHoi)
            REFERENCES dbo.NganHangCauHoi(MaCauHoi),

        CONSTRAINT UQ_TraLoi UNIQUE (MaKetQua, MaCauHoi)
    );
END
GO

-- =========================================================
-- 11. LICH SU VI PHAM KHI THI
-- =========================================================

IF OBJECT_ID(N'dbo.LichSuViPham', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.LichSuViPham (
        MaViPham INT IDENTITY(1,1) PRIMARY KEY,
        MaKetQua INT NOT NULL,
        LoaiViPham NVARCHAR(100) NOT NULL,
        ThoiGian DATETIME2 DEFAULT SYSDATETIME(),
        MoTa NVARCHAR(MAX),

        CONSTRAINT FK_ViPham_KetQua
            FOREIGN KEY (MaKetQua)
            REFERENCES dbo.KetQuaThi(MaKetQua)
            ON DELETE CASCADE
    );
END
GO

-- =========================================================
-- 12. THAO LUAN / HOI DAP
-- =========================================================

IF OBJECT_ID(N'dbo.ThaoLuan', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.ThaoLuan (
        MaThaoLuan INT IDENTITY(1,1) PRIMARY KEY,
        MaKhoaHoc INT NOT NULL,
        MaNguoiDung INT NOT NULL,
        NoiDung NVARCHAR(MAX) NOT NULL,
        NgayGui DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_ThaoLuan_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc)
            ON DELETE CASCADE,

        CONSTRAINT FK_ThaoLuan_NguoiDung
            FOREIGN KEY (MaNguoiDung)
            REFERENCES dbo.NguoiDung(MaNguoiDung)
    );
END
GO

-- =========================================================
-- 13. CHUNG CHI
-- =========================================================

IF OBJECT_ID(N'dbo.ChungChi', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.ChungChi (
        MaChungChi INT IDENTITY(1,1) PRIMARY KEY,
        MaHocVien INT NOT NULL,
        MaKhoaHoc INT NOT NULL,
        DuongDanFile VARCHAR(500),
        NgayCap DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_ChungChi_HocVien
            FOREIGN KEY (MaHocVien)
            REFERENCES dbo.NguoiDung(MaNguoiDung),

        CONSTRAINT FK_ChungChi_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc),

        CONSTRAINT UQ_ChungChi UNIQUE (MaHocVien, MaKhoaHoc)
    );
END
GO

-- =========================================================
-- 14. TAI KHOAN MAU
-- =========================================================

IF NOT EXISTS (
    SELECT 1 FROM dbo.NguoiDung
    WHERE Email = 'admin@tvu.edu.vn'
)
BEGIN
    INSERT INTO dbo.NguoiDung (HoTen, Email, MatKhau, VaiTro)
    VALUES (
        N'Quản Trị Hệ Thống',
        'admin@tvu.edu.vn',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        N'Admin'
    );
END
GO

IF NOT EXISTS (
    SELECT 1 FROM dbo.NguoiDung
    WHERE Email = 'namtv@tvu.edu.vn'
)
BEGIN
    INSERT INTO dbo.NguoiDung (HoTen, Email, MatKhau, VaiTro)
    VALUES (
        N'Trần Văn Nam',
        'namtv@tvu.edu.vn',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        N'GiangVien'
    );
END
GO

IF NOT EXISTS (
    SELECT 1 FROM dbo.NguoiDung
    WHERE Email = 'nhan110123147@sv.tvu.edu.vn'
)
BEGIN
    INSERT INTO dbo.NguoiDung (HoTen, Email, MatKhau, VaiTro)
    VALUES (
        N'Đỗ Thành Nhân',
        'nhan110123147@sv.tvu.edu.vn',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        N'HocVien'
    );
END
GO

-- =========================================================
-- KIEM TRA TAI KHOAN MAU
-- =========================================================

SELECT MaNguoiDung, HoTen, Email, VaiTro
FROM dbo.NguoiDung;
GO

-- =========================================================
-- VIDEO BAI GIANG
-- =========================================================

IF OBJECT_ID(N'dbo.VideoBaiGiang', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.VideoBaiGiang (
        MaVideo INT IDENTITY(1,1) PRIMARY KEY,
        MaKhoaHoc INT NOT NULL,
        TieuDe NVARCHAR(200) NOT NULL,
        MoTa NVARCHAR(MAX),
        DuongDanVideo VARCHAR(500) NOT NULL,
        ThuTu INT DEFAULT 1,
        NgayTao DATETIME2 DEFAULT SYSDATETIME(),

        CONSTRAINT FK_VideoBaiGiang_KhoaHoc
            FOREIGN KEY (MaKhoaHoc)
            REFERENCES dbo.KhoaHoc(MaKhoaHoc)
            ON DELETE CASCADE
    );
END
GO


-- =========================================================
-- KET THUC KHOI TAO DATABASE
-- =========================================================
UPDATE dbo.NguoiDung
SET MatKhau = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE Email IN (
    'admin@tvu.edu.vn',
    'namtv@tvu.edu.vn',
    'nhan110123147@sv.tvu.edu.vn'
);
GO