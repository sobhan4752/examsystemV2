<?php
require_once __DIR__.'/db_connect.php';

function examRows(PDO $db, string $sql, array $args=[]): array {
    $q=$db->prepare($sql);
    $q->execute($args);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function examHtml($text): string {
    return htmlspecialchars((string)$text, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
}

function examModes(): array {
    return ['school'=>'مدرسه','sample'=>'نمونه دولتی','gifted'=>'تیزهوشان'];
}

// Population standard deviation and competition ranking. A missing comparison
// group is distinct from an average score. Ties share the same position.
function examDistribution(array $values): array {
    $n=count($values);
    if (!$n) return [];
    $mean=array_sum($values)/$n;
    $sd=sqrt(array_sum(array_map(fn($x)=>($x-$mean)**2,$values))/$n);
    arsort($values,SORT_NUMERIC);
    $previous=null;
    $position=0;
    $result=[];
    foreach ($values as $id=>$x) {
        ++$position;
        if ($previous===null || abs($x-$previous)>1e-8) $rank=$position;
        $previous=$x;
        $result[$id]=['score'=>$x,'rank'=>$n>1?$rank:null,'count'=>$n,
            'traz'=>$sd>1e-9?(int)round(5000+1000*($x-$mean)/$sd):null];
    }
    return $result;
}

function examReport(PDO $db,int $exam): array {
    $rule=examRows($db,'SELECT * FROM exam_rules WHERE exam_id=?',[$exam])[0]
        ?? ['sample_reasoning'=>10,'sample_grade'=>30,'gifted_reasoning'=>50];
    $weights=[
        'sample'=>[100-$rule['sample_reasoning']-$rule['sample_grade'],$rule['sample_reasoning'],$rule['sample_grade']],
        'gifted'=>[100-$rule['gifted_reasoning'],$rule['gifted_reasoning'],0]
    ];
    $subjects=array_column(examRows($db,'SELECT es.*, l.name FROM exam_subjects es
        LEFT JOIN lessons l ON l.id=es.lesson_id WHERE es.exam_id=? ORDER BY es.lesson_id',[$exam]),null,'lesson_id');
    $grades=array_column(examRows($db,'SELECT user_id,grade FROM exam_grades WHERE exam_id=?',[$exam]),'grade','user_id');
    $students=[];
    foreach (examRows($db,"SELECT s.*,u.name FROM scores s JOIN users u ON u.id=s.user_id
        WHERE s.exam_id=? AND s.approved=1 AND u.role='student'",[$exam]) as $s) {
        $id=$s['user_id'];
        $lid=$s['lesson_id'];
        $students[$id]['name']=$s['name'];
        $total=$s['correct']+$s['wrong']+$s['unanswered'];
        if (!isset($subjects[$lid]) || $total<=0 || $total!=$subjects[$lid]['questions']
            || min($s['correct'],$s['wrong'],$s['unanswered'])<0) {
            $students[$id]['invalid']=true;
            continue;
        }
        $pct=100*(3*$s['correct']-$s['wrong'])/(3*$total);
        $students[$id]['lessons'][$lid]=$s+['pct'=>$pct];
        $byLesson[$lid][$id]=$pct;
    }
    $results=$missing=$lessonResults=[];
    foreach ($byLesson ?? [] as $lid=>$values) $lessonResults[$lid]=examDistribution($values);
    foreach ($students as $id=>$student) {
        $sum=$den=[0,0];
        $pending=[false,false];
        foreach ($subjects as $lid=>$subject) {
            $group=$subject['reasoning'];
            if (!isset($student['lessons'][$lid])) {
                $pending[$group]=true;
                continue;
            }
            $sum[$group]+=$student['lessons'][$lid]['pct']*$subject['weight'];
            $den[$group]+=$subject['weight'];
        }
        $parts=[null,null,isset($grades[$id])?$grades[$id]*5:null];
        foreach ([0,1] as $i) {
            if (!$pending[$i] && $den[$i]>0) $parts[$i]=$sum[$i]/$den[$i];
        }
        $students[$id]['parts']=$parts;
        if (!empty($student['invalid'])) {
            foreach (examModes() as $mode=>$label) $missing[$mode][$id]=['مغایرت تعداد سؤال یا پاسخ'];
            continue;
        }
        if (array_sum($den)>0 && !in_array(true,$pending,true)) {
            $results['school'][$id]=array_sum($sum)/array_sum($den);
        } else {
            $missing['school'][$id]=['نمرهٔ تأییدشدهٔ همهٔ درس‌ها'];
        }
        foreach ($weights as $mode=>$mix) {
            $score=0;
            foreach ($mix as $i=>$w) {
                if ($w<=0) continue;
                if ($parts[$i]===null) $missing[$mode][$id][]=['دروس تحصیلی','استعداد تحلیلی','معدل'][$i];
                else $score+=$parts[$i]*$w/100;
            }
            if (empty($missing[$mode][$id])) $results[$mode][$id]=$score;
        }
    }
    foreach (examModes() as $mode=>$label) $results[$mode]=examDistribution($results[$mode] ?? []);
    return compact('rule','weights','subjects','grades','students','results','missing','lessonResults');
}
