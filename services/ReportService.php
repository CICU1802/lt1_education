<?php
namespace services;

use \repositories\ReportRepository;
use \repositories\ClassRepository; // Cần để lấy danh sách lớp

class ReportService
{
    private $reportRepository;
    private $classRepository;

    public function __construct()
    {
        $this->reportRepository = new ReportRepository();
        $this->classRepository = new ClassRepository();
    }
    
    /**
     * Lấy các chỉ số thống kê nhanh cho các stat cards.
     */
    public function getReportSummaryStats()
    {
        $overallStats = $this->reportRepository->getOverallStats();
        $atRiskStudents = $this->reportRepository->getAtRiskStudents();

        return [
            'overallGpa' => $overallStats['overall_gpa'] ?? 0,
            'excellentStudents' => $overallStats['excellent_students_count'] ?? 0,
            'atRiskStudents' => count($atRiskStudents)
        ];
    }


    /**
     * Lấy toàn bộ dữ liệu đã xử lý cho trang báo cáo.
     */
    public function getAcademicPerformanceReport()
    {
        return [
            'gradeDistribution' => $this->getGradeDistribution(),
            'classPerformance' => $this->getClassPerformance(),
            'subjectPerformance' => $this->getSubjectPerformance(),
        ];
    }

    /**
     * Phân loại học sinh theo GPA để vẽ biểu đồ Phổ điểm.
     */
    private function getGradeDistribution()
    {
        $studentGPAs = $this->reportRepository->calculateAllStudentGPAs();
        $distribution = [
            'Giỏi (8.5 - 10)' => 0,
            'Khá (6.5 - 8.4)' => 0,
            'Trung bình (5.0 - 6.4)' => 0,
            'Yếu (3.5 - 4.9)' => 0,
            'Kém (< 3.5)' => 0,
        ];

        foreach ($studentGPAs as $student) {
            $gpa = $student['gpa'];
            if ($gpa >= 8.5) $distribution['Giỏi (8.5 - 10)']++;
            elseif ($gpa >= 6.5) $distribution['Khá (6.5 - 8.4)']++;
            elseif ($gpa >= 5.0) $distribution['Trung bình (5.0 - 6.4)']++;
            elseif ($gpa >= 3.5) $distribution['Yếu (3.5 - 4.9)']++;
            else $distribution['Kém (< 3.5)']++;
        }
        return $distribution;
    }

    /**
     * Lấy dữ liệu hiệu suất các lớp học.
     */
    private function getClassPerformance()
    {
        return $this->reportRepository->calculateAllClassGPAs();
    }

    /**
     * Tính toán các chỉ số thống kê cho từng môn học.
     */
    private function getSubjectPerformance()
    {
        $gradesBySubject = $this->reportRepository->getAllGradesBySubject();
        $subjectData = [];
        // Gom nhóm điểm theo môn
        foreach ($gradesBySubject as $grade) {
            $subjectData[$grade['subject_name']][] = (float)$grade['score'];
        }

        $results = [];
        foreach ($subjectData as $subjectName => $scores) {
            $count = count($scores);
            if ($count === 0) continue;

            // Tính Trung bình (Mean)
            $mean = array_sum($scores) / $count;

            // Tính Phương sai (Variance)
            $variance = 0.0;
            foreach ($scores as $score) {
                $variance += pow($score - $mean, 2);
            }
            $variance /= $count;
            
            // Tính Độ lệch chuẩn (Standard Deviation)
            $stdDev = sqrt($variance);

            $results[] = [
                'subject_name' => $subjectName,
                'mean' => round($mean, 2),
                'variance' => round($variance, 2),
                'std_dev' => round($stdDev, 2),
            ];
        }
        return $results;
    }

    /**
     * Lấy dữ liệu cho các báo cáo chi tiết và thống kê nhân sự.
     */
    public function getDetailedReports()
    {
        return [
            'topStudents' => $this->reportRepository->getTopPerformingStudents(10),
            'atRiskStudents' => $this->reportRepository->getAtRiskStudents(),
            'teacherAssignments' => $this->reportRepository->getTeacherAssignmentStats(),
            'allClasses' => $this->classRepository->findAllWithDetails() // Lấy danh sách lớp cho dropdown
        ];
    }
    
    /**
     * Xử lý và xoay trục dữ liệu điểm của một lớp để hiển thị.
     */
    public function processClassGradeSheet($classId)
    {
        $rawGrades = $this->reportRepository->getGradesForClass($classId);
        
        $students = [];
        $subjects = [];
        
        foreach ($rawGrades as $grade) {
            // Xây dựng danh sách học sinh
            $students[$grade['student_id']] = $grade['student_name'];
            // Xây dựng danh sách môn học
            $subjects[$grade['subject_id']] = $grade['subject_name'];
            // Gán điểm
            $grades[$grade['student_id']][$grade['subject_id']] = round($grade['average_score'], 2);
        }
        
        // Sắp xếp môn học và học sinh để hiển thị nhất quán
        ksort($students);
        ksort($subjects);

        return [
            'students' => $students,
            'subjects' => $subjects,
            'grades' => $grades ?? []
        ];
    }
}
