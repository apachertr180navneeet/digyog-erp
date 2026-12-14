<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');
        $pw = Hash::make('password');

        // 1. Roles
        $roleIds = [];
        foreach ([
            ['Admin', 'admin', 'Full organization ERP access'],
            ['HR', 'hr', 'Employees, Attendance, Leaves final approval & Payroll'],
            ['Project Manager', 'manager', 'Projects, Tasks, Carry-forward, Stage 2 approvals'],
            ['Team Leader', 'team-leader', 'Squad tasks, reviews & daily reports'],
            ['Employee', 'employee', 'Self-service attendance, tasks, leaves & payslips'],
        ] as [$name, $slug, $desc]) {
            $roleIds[$slug] = DB::table('roles')->insertGetId([
                'name' => $name, 'slug' => $slug, 'description' => $desc,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 2. Departments
        $deptIds = [];
        foreach ([
            ['DEP-01', 'Executive'],
            ['DEP-02', 'Human Resources'],
            ['DEP-03', 'Project Management'],
            ['DEP-04', 'Backend Engineering'],
            ['DEP-05', 'Frontend Engineering'],
            ['DEP-06', 'UI/UX Design'],
            ['DEP-07', 'Quality Assurance'],
            ['DEP-08', 'DevOps & Cloud'],
        ] as [$code, $name]) {
            $deptIds[$name] = DB::table('departments')->insertGetId([
                'code' => $code, 'name' => $name, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 3. Users & Employees
        $empData = [
            ['DYG-001','Aarav','Sharma','aarav.sharma@digyog.in','admin','+91 98201 44120','Executive','2021-04-01',185000,'#2563EB','Active'],
            ['DYG-002','Priya','Nair','priya.nair@digyog.in','hr','+91 98202 55310','Human Resources','2021-06-12',92000,'#7C3AED','Active'],
            ['DYG-003','Rohan','Deshmukh','rohan.deshmukh@digyog.in','manager','+91 98203 77891','Project Management','2021-09-15',128000,'#0891B2','Active'],
            ['DYG-004','Vikram','Kulkarni','vikram.kulkarni@digyog.in','team-leader','+91 98204 88102','Backend Engineering','2022-01-03',112000,'#16A34A','Active'],
            ['DYG-005','Ananya','Iyer','ananya.iyer@digyog.in','team-leader','+91 98205 66423','Frontend Engineering','2022-02-20',108000,'#D97706','Active'],
            ['DYG-006','Sneha','Patel','sneha.patel@digyog.in','employee','+91 98206 33219','UI/UX Design','2022-05-14',88000,'#DB2777','Active'],
            ['DYG-007','Arjun','Mehta','arjun.mehta@digyog.in','employee','+91 98207 90124','Backend Engineering','2022-08-11',82000,'#2563EB','Active'],
            ['DYG-008','Kavita','Joshi','kavita.joshi@digyog.in','team-leader','+91 98208 45672','Quality Assurance','2022-11-02',86000,'#0D9488','Active'],
            ['DYG-009','Siddharth','Rao','siddharth.rao@digyog.in','employee','+91 98209 21348','DevOps & Cloud','2023-01-19',96000,'#4F46E5','Active'],
            ['DYG-010','Neha','Verma','neha.verma@digyog.in','employee','+91 98210 78541','Frontend Engineering','2023-03-06',68000,'#EA580C','Active'],
            ['DYG-011','Rahul','Gupta','rahul.gupta@digyog.in','employee','+91 98211 65439','Backend Engineering','2023-07-18',74000,'#0284C7','Active'],
            ['DYG-012','Pooja','Menon','pooja.menon@digyog.in','employee','+91 98212 11908','Quality Assurance','2023-10-04',62000,'#9333EA','On Leave'],
        ];

        $empIds = [];
        $userIds = [];
        foreach ($empData as $e) {
            [$code,$fn,$ln,$email,$role,$phone,$dept,$join,$sal,$col,$status] = $e;
            $uid = DB::table('users')->insertGetId([
                'role_id' => $roleIds[$role],
                'name' => "$fn $ln",
                'email' => $email,
                'password' => $pw,
                'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $userIds[$code] = $uid;
            $empIds[$code] = DB::table('employees')->insertGetId([
                'user_id' => $uid,
                'employee_code' => $code,
                'first_name' => $fn,
                'last_name' => $ln,
                'phone' => $phone,
                'joining_date' => $join,
                'department_id' => $deptIds[$dept],
                'employment_type' => 'Full-Time',
                'status' => $status,
                'monthly_salary' => $sal,
                'avatar_color' => $col,
                'skills' => 'Laravel, PHP, MySQL, Bootstrap 5, JavaScript',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 4. Designations
        DB::table('designations')->insert([
            ['code'=>'DSG-01','title'=>'Managing Director','department_id'=>$deptIds['Executive'],'level'=>'E1','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'DSG-02','title'=>'HR Manager','department_id'=>$deptIds['Human Resources'],'level'=>'M1','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'DSG-03','title'=>'Senior Project Manager','department_id'=>$deptIds['Project Management'],'level'=>'M2','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'DSG-04','title'=>'Team Lead - Laravel','department_id'=>$deptIds['Backend Engineering'],'level'=>'L5','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'DSG-05','title'=>'Team Lead - React','department_id'=>$deptIds['Frontend Engineering'],'level'=>'L5','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'DSG-06','title'=>'QA Lead','department_id'=>$deptIds['Quality Assurance'],'level'=>'L5','is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
        ]);

        // 5. Teams
        $teamIds = [];
        foreach ([
            ['TM-01','Core Backend Squad','Backend Engineering','DYG-004'],
            ['TM-02','Frontend Velocity','Frontend Engineering','DYG-005'],
            ['TM-03','QA Guardians','Quality Assurance','DYG-008'],
            ['TM-04','Design Studio','UI/UX Design','DYG-006'],
            ['TM-05','Cloud & Infra Ops','DevOps & Cloud','DYG-009'],
        ] as [$code,$name,$dept,$lead]) {
            $teamIds[$code] = DB::table('teams')->insertGetId([
                'code'=>$code,'name'=>$name,'department_id'=>$deptIds[$dept],'leader_id'=>$empIds[$lead],
                'is_active'=>true,'created_at'=>$now,'updated_at'=>$now,
            ]);
        }

        // 6. Projects
        $projIds = [];
        foreach ([
            ['PRJ-101','Digyog Internal ERP Portal','Internal (Digyog)','DYG-003','2026-09-01','2027-03-31','High','In Progress',72,1200,840,1850000,'Laravel, MySQL, Bootstrap 5'],
            ['PRJ-102','BharatFin Wealth App','BharatFin Advisors','DYG-003','2026-07-01','2027-01-15','High','In Progress',86,980,820,2400000,'React, Node.js, PostgreSQL'],
            ['PRJ-103','KisanMart B2B Commerce','KisanMart Agro Tech','DYG-004','2026-08-15','2027-02-28','Medium','In Progress',54,860,490,1520000,'Laravel, Vue, Redis'],
            ['PRJ-104','MedCare Hospital HMS','MedCare Hospitals','DYG-005','2026-03-01','2026-11-30','High','Completed',100,1100,1080,2100000,'PHP, MySQL, Bootstrap 5'],
            ['PRJ-105','EduSpark LMS Redesign','EduSpark Learning','DYG-006','2026-10-01','2027-04-15','Low','On Hold',38,520,210,980000,'Figma, React, Bootstrap'],
            ['PRJ-106','FleetTrack Logistics API','SwiftMove Cargo','DYG-009','2026-12-01','2027-05-30','Medium','Planning',18,640,90,1250000,'Node.js, MongoDB, Docker'],
        ] as [$c,$n,$cl,$pm,$sd,$ed,$pr,$st,$pg,$eh,$ah,$bg,$stk]) {
            $projIds[$c] = DB::table('projects')->insertGetId([
                'code'=>$c,'name'=>$n,'client_name'=>$cl,'manager_id'=>$empIds[$pm],'start_date'=>$sd,'end_date'=>$ed,
                'priority'=>$pr,'status'=>$st,'progress_percent'=>$pg,'estimated_hours'=>$eh,'actual_hours'=>$ah,
                'budget'=>$bg,'tech_stack'=>$stk,'created_at'=>$now,'updated_at'=>$now,
            ]);
        }

        // 7. Tasks
        foreach ([
            ['TSK-201','PRJ-101','TM-01','DYG-007','Build Attendance Session API','High','In Progress','2026-12-16',18,14,0],
            ['TSK-202','PRJ-101','TM-04','DYG-006','Design Payroll Slip Print UI','High','Completed','2026-12-12',8,8,0],
            ['TSK-203','PRJ-102','TM-02','DYG-010','Portfolio Analytics Graph','Medium','In Review','2026-12-15',12,10,1],
            ['TSK-204','PRJ-103','TM-01','DYG-011','Fix Payment Webhook Timeout','Critical','Overdue','2026-12-10',12,18,2],
            ['TSK-205','PRJ-104','TM-03','DYG-008','Write Regression Suite v2.4','Medium','Completed','2026-11-28',16,16,0],
            ['TSK-206','PRJ-106','TM-05','DYG-009','Dockerize Staging Pipeline','Medium','To Do','2026-12-22',10,2,0],
            ['TSK-207','PRJ-101','TM-01','DYG-004','Leave Approval Workflow Hook','High','Testing','2026-12-18',14,11,0],
            ['TSK-208','PRJ-105','TM-04','DYG-006','LMS Wireframe Revisions','Low','On Hold','2027-01-25',16,6,1],
        ] as [$c,$p,$tm,$as,$t,$pr,$st,$due,$eh,$ah,$cf]) {
            DB::table('tasks')->insert([
                'code'=>$c,'project_id'=>$projIds[$p],'team_id'=>$teamIds[$tm],'assignee_id'=>$empIds[$as],
                'created_by'=>$userIds['DYG-003'],'title'=>$t,'priority'=>$pr,'status'=>$st,'due_date'=>$due,
                'estimated_hours'=>$eh,'actual_hours'=>$ah,'carry_forward_count'=>$cf,
                'created_at'=>$now,'updated_at'=>$now,
            ]);
        }

        // 8. Leave Types, Balances & Sample Requests
        $ltIds = [];
        foreach ([
            ['CL','Casual Leave',8,true,false],
            ['SL','Sick Leave',6,true,false],
            ['PL','Paid Leave',12,true,true],
            ['UL','Unpaid Leave (LWP)',0,false,false],
            ['CO','Comp Off',0,true,false],
        ] as [$c,$n,$q,$paid,$cf]) {
            $ltIds[$c] = DB::table('leave_types')->insertGetId([
                'code'=>$c,'name'=>$n,'annual_quota'=>$q,'is_paid'=>$paid,'carry_forward'=>$cf,
                'created_at'=>$now,'updated_at'=>$now,
            ]);
        }
        foreach ($empIds as $eid) {
            foreach (['CL'=>8,'SL'=>6,'PL'=>12] as $code => $q) {
                DB::table('leave_balances')->insert([
                    'employee_id'=>$eid,'leave_type_id'=>$ltIds[$code],'year'=>2026,
                    'allocated'=>$q,'used'=>2,'available'=>$q-2,'created_at'=>$now,'updated_at'=>$now,
                ]);
            }
        }
        DB::table('leave_requests')->insert([
            ['request_code'=>'LV-401','employee_id'=>$empIds['DYG-010'],'leave_type_id'=>$ltIds['CL'],'from_date'=>'2026-12-18','to_date'=>'2026-12-19','day_part'=>'Full Day','total_days'=>2,'reason'=>'Family function','stage'=>'HR Pending','manager_reviewed_by'=>$userIds['DYG-003'],'manager_reviewed_at'=>$now,'balance_deducted'=>false,'created_at'=>$now,'updated_at'=>$now],
            ['request_code'=>'LV-402','employee_id'=>$empIds['DYG-011'],'leave_type_id'=>$ltIds['SL'],'from_date'=>'2026-12-16','to_date'=>'2026-12-16','day_part'=>'First Half','total_days'=>0.5,'reason'=>'Medical appointment','stage'=>'Manager Pending','manager_reviewed_by'=>null,'manager_reviewed_at'=>null,'balance_deducted'=>false,'created_at'=>$now,'updated_at'=>$now],
        ]);

        // 9. Salary Components & December 2026 Payroll Draft
        DB::table('salary_components')->insert([
            ['code'=>'BASIC','name'=>'Basic Salary','type'=>'Earning','calc_note'=>'50% of Monthly','is_statutory'=>false,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'HRA','name'=>'House Rent Allowance','type'=>'Earning','calc_note'=>'40% of Basic','is_statutory'=>false,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'CONV','name'=>'Conveyance Allowance','type'=>'Earning','calc_note'=>'Fixed slab','is_statutory'=>false,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'SPEC','name'=>'Special Allowance','type'=>'Earning','calc_note'=>'Balance','is_statutory'=>false,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'PF','name'=>'Provident Fund (PF)','type'=>'Deduction','calc_note'=>'Configurable statutory','is_statutory'=>true,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'PT','name'=>'Professional Tax (PT)','type'=>'Deduction','calc_note'=>'₹200/month slab','is_statutory'=>true,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['code'=>'LWP','name'=>'Leave Without Pay','type'=>'Deduction','calc_note'=>'Per Day × Unpaid Days','is_statutory'=>false,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now],
        ]);

        $runId = DB::table('payroll_runs')->insertGetId([
            'period_label'=>'December 2026','month'=>12,'year'=>2026,'divisor_days'=>30,'status'=>'Manager Review',
            'generated_by'=>$userIds['DYG-002'],'created_at'=>$now,'updated_at'=>$now,
        ]);
        $totG = 0; $totD = 0; $totN = 0;
        foreach ($empData as $idx => $e) {
            $sal = $e[8]; $days = $idx === 10 ? 25 : 26;
            $pd = round($sal / 30, 2);
            $gross = round($pd * $days, 2);
            $ded = $sal > 50000 ? 2000 : 1200;
            $net = $gross - $ded;
            $totG += $gross; $totD += $ded; $totN += $net;
            DB::table('payroll_items')->insert([
                'payroll_run_id'=>$runId,'employee_id'=>$empIds[$e[0]],'monthly_salary'=>$sal,
                'divisor_days'=>30,'per_day_salary'=>$pd,'payable_days'=>$days,'gross_payable'=>$gross,
                'additional_earnings'=>0,'total_deductions'=>$ded,'net_salary'=>$net,'is_locked'=>false,
                'created_at'=>$now,'updated_at'=>$now,
            ]);
        }
        DB::table('payroll_runs')->where('id',$runId)->update([
            'total_gross'=>$totG,'total_deductions'=>$totD,'total_net'=>$totN,
        ]);

        // 10. Efficiency Weights (Total = 100%)
        DB::table('efficiency_weights')->insert([
            ['metric_key'=>'task_completion','metric_label'=>'Task Completion','weight_percent'=>30,'created_at'=>$now,'updated_at'=>$now],
            ['metric_key'=>'on_time_delivery','metric_label'=>'On-Time Delivery','weight_percent'=>25,'created_at'=>$now,'updated_at'=>$now],
            ['metric_key'=>'estimated_vs_actual','metric_label'=>'Estimated vs Actual Hours','weight_percent'=>15,'created_at'=>$now,'updated_at'=>$now],
            ['metric_key'=>'work_quality','metric_label'=>'Work Quality / Review','weight_percent'=>20,'created_at'=>$now,'updated_at'=>$now],
            ['metric_key'=>'daily_report_compliance','metric_label'=>'Daily Report Compliance','weight_percent'=>10,'created_at'=>$now,'updated_at'=>$now],
        ]);

        // 11. Today's Attendance & Holidays & Settings & Notifications
        $today = Carbon::today('Asia/Kolkata')->toDateString();
        foreach (array_slice($empData, 0, 10) as $i => $e) {
            DB::table('attendance_days')->insert([
                'employee_id'=>$empIds[$e[0]],'attendance_date'=>$today,
                'status'=> $i === 3 ? 'Late' : 'Present',
                'gross_minutes'=>480,'break_minutes'=>42,'net_minutes'=>438,
                'is_late'=> $i === 3,'created_at'=>$now,'updated_at'=>$now,
            ]);
        }
        DB::table('public_holidays')->insert([
            ['name'=>'Republic Day','holiday_date'=>'2026-01-26','type'=>'National','created_at'=>$now,'updated_at'=>$now],
            ['name'=>'Independence Day','holiday_date'=>'2026-08-15','type'=>'National','created_at'=>$now,'updated_at'=>$now],
            ['name'=>'Gandhi Jayanti','holiday_date'=>'2026-10-02','type'=>'National','created_at'=>$now,'updated_at'=>$now],
            ['name'=>'Christmas Day','holiday_date'=>'2026-12-25','type'=>'Festival','created_at'=>$now,'updated_at'=>$now],
        ]);
        DB::table('settings')->insert([
            ['group'=>'company','key'=>'company_name','value'=>'Digyog IT Solutions Pvt. Ltd.','created_at'=>$now,'updated_at'=>$now],
            ['group'=>'general','key'=>'timezone','value'=>'Asia/Kolkata','created_at'=>$now,'updated_at'=>$now],
            ['group'=>'general','key'=>'currency','value'=>'INR','created_at'=>$now,'updated_at'=>$now],
            ['group'=>'payroll','key'=>'payroll_divisor','value'=>'30','created_at'=>$now,'updated_at'=>$now],
            ['group'=>'attendance','key'=>'grace_minutes','value'=>'15','created_at'=>$now,'updated_at'=>$now],
        ]);
        DB::table('app_notifications')->insert([
            ['user_id'=>$userIds['DYG-001'],'category'=>'Leave Approval','title'=>'Leave Pending HR Final Approval','message'=>'Neha Verma (DYG-010) requested 2 days CL (18–19 Dec).','link_url'=>'/leaves','is_read'=>false,'created_at'=>$now,'updated_at'=>$now],
            ['user_id'=>$userIds['DYG-001'],'category'=>'Task Overdue','title'=>'TSK-204 Overdue Alert','message'=>'KisanMart Payment Webhook Timeout is overdue.','link_url'=>'/tasks','is_read'=>false,'created_at'=>$now,'updated_at'=>$now],
            ['user_id'=>$userIds['DYG-001'],'category'=>'Payroll Approval','title'=>'December 2026 Payroll Ready','message'=>'Draft awaits Manager Review before HR Final Lock.','link_url'=>'/payroll','is_read'=>false,'created_at'=>$now,'updated_at'=>$now],
        ]);
        DB::table('calendar_events')->insert([
            ['title'=>'Payroll Draft Lock','category'=>'Finance','start_date'=>'2026-12-15','start_time'=>'17:00:00','description'=>'December payroll review deadline','created_by'=>$userIds['DYG-002'],'created_at'=>$now,'updated_at'=>$now],
            ['title'=>'Sprint 24 Review','category'=>'Project Milestone','start_date'=>'2026-12-18','start_time'=>'11:00:00','description'=>'Digyog ERP Phase 1 live demo','created_by'=>$userIds['DYG-003'],'created_at'=>$now,'updated_at'=>$now],
        ]);
    }
}
