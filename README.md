```mermaid```
classDiagram
    direction LR

    NienKhoa {
        +AcademicYearID: INT (PK)
        +Name: NVARCHAR(100)
        +StartDate: DATE
        +EndDate: DATE
        +Active: BIT
    }

    NguoiDung {
        +UserID: INT (PK)
        +FullName: NVARCHAR(100)
        +Address: NVARCHAR(255)
        +Avatar: NVARCHAR(255)
        +CreatedAt: DATETIME
        +Password: NVARCHAR(100)
        +Phone: NVARCHAR(20)
        +Provider: NVARCHAR(50)
        +StudentCode: NVARCHAR(20)
    }

    LopHoc {
        +ClassID: INT (PK)
        +ClassCode: NVARCHAR(50)
        +Name: NVARCHAR(100)
        +CreatedAt: DATETIME
        +AcademicYearID: INT (FK)
        +GradeID: INT (FK)
        +HomeroomTeacherID: INT (FK)
    }

    HocSinh {
        +StudentID: INT (PK)
        +StudentCode: NVARCHAR(20) (UNIQUE)
        +ClassID: INT (FK)
        +UserID: INT (FK)
    }

    GiaoVien {
        +TeacherID: INT (PK)
        +TeacherCode: NVARCHAR(20) (UNIQUE)
        +SubjectID: INT (FK)
        +DepartmentID: INT (FK)
        +UserID: INT (FK)
    }

    ToBoMon {
        +SubjectDepartmentID: INT (PK)
        +Name: NVARCHAR(100)
        +SubjectID: INT (FK)
    }

    MonHoc {
        +SubjectID: INT (PK)
        +SubjectCode: NVARCHAR(50)
        +Name: NVARCHAR(255)
    }

    Khoi {
        +GradeID: INT (PK)
        +Name: NVARCHAR(100)
        +OrderIndex: INT
    }

    KhoaHoc {
        +CourseID: INT (PK)
        +Name: NVARCHAR(150)
        +Description: NVARCHAR(MAX)
        +ShortDescription: NVARCHAR(255)
        +Thumbnail: NVARCHAR(255)
        +GradeID: INT (FK)
        +SubjectID: INT (FK)
        +TeacherID: INT (FK)
    }

    Chuong {
        +ChapterID: INT (PK)
        +Title: NVARCHAR(150)
        +SortOrder: INT
        +CourseID: INT (FK)
    }

    BaiGiang {
        +CourseLessonID: INT (PK)
        +Title: NVARCHAR(255)
        +DurationMinutes: INT
        +SortOrder: INT
        +VideoUrl: NVARCHAR(500)
        +ChapterID: INT (FK)
    }

    BaiKiemTra {
        +ExamID: INT (PK)
        +Description: NVARCHAR(MAX)
        +ExamType: NVARCHAR(100)
        +IsPublic: BIT
        +Name: NVARCHAR(255)
        +Status: NVARCHAR(50)
        +TimeLimit: INT
        +CreatedBy: INT (FK)
        +GradeID: INT (FK)
        +SubjectID: INT (FK)
    }

    BuoiKiemTra {
        +ExamSessionID: INT (PK)
        +EndTime: DATETIME
        +IsLocked: BIT
        +StartTime: DATETIME
        +ClassID: INT (FK)
        +CreatedBy: INT (FK)
        +ExamID: INT (FK)
    }

    KetQuaKiemTra {
        +ExamResultID: INT (PK)
        +AnswerJson: NVARCHAR(MAX)
        +DurationUsed: INT
        +Score: FLOAT
        +SubmittedAt: DATETIME
        +ExamID: INT (FK)
        +ExamSessionID: INT (FK)
        +StudentID: INT (FK)
    }

    NganHangDeThi {
        +ExamBankID: INT (PK)
        +CreatedAt: DATETIME
        +UpdatedAt: DATETIME
        +ExamID: INT (FK)
    }

    CauHoi {
        +QuestionID: INT (PK)
        +Content: NVARCHAR(MAX)
        +CorrectAnswer: NVARCHAR(255)
        +Points: FLOAT
        +Type: NVARCHAR(50)
        +ExamID: INT (FK)
    }

    LuaChon {
        +ChoiceID: INT (PK)
        +Content: NVARCHAR(255)
        +IsCorrect: BIT
        +QuestionID: INT (FK)
    }

    VaiTro {
        +RoleID: INT (PK)
        +Name: NVARCHAR(100)
        +Description: NVARCHAR(255)
    }

    QuyenHan {
        +PermissionID: INT (PK)
        +Name: NVARCHAR(100)
        +Module: NVARCHAR(100)
        +Endpoint: NVARCHAR(255)
        +Method: NVARCHAR(20)
    }

    TinNhanEmail {
        +EmailMessageID: INT (PK)
        +Content: NVARCHAR(MAX)
        +ReceivedAt: DATETIME
        +Replied: BIT
        +Sender: NVARCHAR(255)
        +Subject: NVARCHAR(255)
    }

    %% --- Bang N-N (Many-to-Many Tables) ---

    LopHocHocSinh {
        <<FK Table>>
        +ClassID: INT (PK, FK)
        +StudentID: INT (PK, FK)
    }

    PhanCongGiaoVien {
        <<FK Table>>
        +ClassID: INT (PK, FK)
        +TeacherID: INT (PK, FK)
        +StartDate: DATE
        +EndDate: DATE
    }

    VaiTroNguoiDung {
        <<FK Table>>
        +UserID: INT (PK, FK)
        +RoleID: INT (PK, FK)
    }

    VaiTroQuyenHan {
        <<FK Table>>
        +RoleID: INT (PK, FK)
        +PermissionID: INT (PK, FK)
    }

    %% --- Mối quan hệ Khóa ngoại (Foreign Key Relationships) ---

    NienKhoa "1" -- "0..N" LopHoc : FK_Class_AcademicYear
    Khoi "1" -- "0..N" LopHoc : (GradeID)
    NguoiDung "1" -- "0..N" LopHoc : FK_Class_HomeroomTeacher
    
    NguoiDung "1" -- "0..1" HocSinh : FK_Student_User
    LopHoc "1" -- "0..N" HocSinh : FK_Student_Class
    
    NguoiDung "1" -- "0..1" GiaoVien : FK_Teacher_User
    ToBoMon "1" -- "0..N" GiaoVien : FK_Teacher_SubjectDepartment
    MonHoc "1" -- "0..N" GiaoVien : (SubjectID)

    MonHoc "1" -- "0..N" ToBoMon : (SubjectID)

    Khoi "1" -- "0..N" KhoaHoc : (GradeID)
    MonHoc "1" -- "0..N" KhoaHoc : (SubjectID)
    GiaoVien "1" -- "0..N" KhoaHoc : FK_Course_Teacher

    KhoaHoc "1" -- "0..N" Chuong : FK_Chapter_Course
    Chuong "1" -- "0..N" BaiGiang : (ChapterID)

    NguoiDung "1" -- "0..N" BaiKiemTra : (CreatedBy)
    Khoi "1" -- "0..N" BaiKiemTra : (GradeID)
    MonHoc "1" -- "0..N" BaiKiemTra : (SubjectID)

    LopHoc "1" -- "0..N" BuoiKiemTra : (ClassID)
    NguoiDung "1" -- "0..N" BuoiKiemTra : (CreatedBy)
    BaiKiemTra "1" -- "0..N" BuoiKiemTra : (ExamID)

    BaiKiemTra "1" -- "0..N" KetQuaKiemTra : (ExamID)
    BuoiKiemTra "1" -- "0..N" KetQuaKiemTra : (ExamSessionID)
    HocSinh "1" -- "0..N" KetQuaKiemTra : (StudentID)

    BaiKiemTra "1" -- "0..N" NganHangDeThi : (ExamID)
    BaiKiemTra "1" -- "0..N" CauHoi : (ExamID)
    CauHoi "1" -- "0..N" LuaChon : (QuestionID)

    %% --- Quan hệ N-N ---
    LopHoc "1" -- "0..N" LopHocHocSinh : FK_ClassStudent_Class
    HocSinh "1" -- "0..N" LopHocHocSinh : FK_ClassStudent_Student

    LopHoc "1" -- "0..N" PhanCongGiaoVien : FK_TeachingAssignment_Class
    GiaoVien "1" -- "0..N" PhanCongGiaoVien : FK_TeachingAssignment_Teacher

    NguoiDung "1" -- "0..N" VaiTroNguoiDung : (UserID)
    VaiTro "1" -- "0..N" VaiTroNguoiDung : (RoleID)

    VaiTro "1" -- "0..N" VaiTroQuyenHan : (RoleID)
    QuyenHan "1" -- "0..N" VaiTroQuyenHan : (PermissionID)
