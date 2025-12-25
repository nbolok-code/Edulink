<?php
$coookie_name="Nathan";
$cookie_value="2";


setcookie($coookie_name,$cookie_value,time()+ 86400 *30,"/");
if(!isset($_COOKIE['$coookie_name'])){
	echo "cookie named '". $coookie_name. "'is not set" ;
}else{
	echo "cookie named ' ". $coookie_name. "'is set";
}

?>
INSERT INTO `ict_exam_timetable` (`id`, `course_code`, `day`, `start_time`, `end_time`, `invigilator`) VALUES
(1, 'BICT2103', 'Monday', '08:00:00', '09:30:00', 'TA'),
 
(5, 'BCWV1106', 'Tuesday', '08:00:00', '09:30:00', 'CM'),
 
(9, 'BICT2101', 'Wednesday', '08:00:00', '09:30:00', 'DM'),

(13, 'BSSE3105', 'Thursday', '08:00:00', '09:30:00', 'EM'),
 
COMMIT;