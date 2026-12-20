"""Integration test using a new, private SQLite database and synthetic sessions."""
import os
import pathlib
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.parse
import urllib.request
from urllib.error import HTTPError

ROOT = pathlib.Path(__file__).resolve().parents[1]
PHP = os.getenv('PHP_BIN', 'php')


def run(directory):
    db = pathlib.Path(directory) / 'test.sqlite'
    con = sqlite3.connect(db)
    con.executescript((ROOT / 'database/schema.sql').read_text())
    con.executescript("""
        INSERT INTO users (id,name,code,password,role) VALUES
          (1,'Admin','a','unused','admin'),(2,'Student','b','unused','student'),
          (3,'Other','c','unused','student');
        INSERT INTO exams(id,name,jalali_date,status) VALUES(1,'sample','1404/01/01','active');
        INSERT INTO lessons(id,name) VALUES(1,'math');
        INSERT INTO scores(user_id,exam_id,lesson_id,correct,unanswered,approved) VALUES(2,1,1,12,8,1),(3,1,1,10,10,1);
        INSERT INTO messages(sender_id,receiver_id,subject,message) VALUES
          (1,2,'inbound_one','inbox'),(1,2,'inbound_two','inbox'),(1,3,'third','private');
    """)
    env = dict(os.environ, EXAM_SQLITE_PATH=str(db))
    php = [PHP, '-d', 'session.save_path='+directory, '-d', 'display_errors=0']
    for role, uid in [('student',2), ('admin',1)]:
        subprocess.run(php+['-r', 'session_id($argv[1]);session_start();$_SESSION[$argv[1]."_id"]=(int)$argv[2];', role,str(uid)],check=True)
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        port = sock.getsockname()[1]
    addr = '127.0.0.1:'+str(port)
    proc = subprocess.Popen(php+['-S',addr], cwd=ROOT, env=env)
    try:
        for _ in range(60):
            try:
                socket.create_connection(('127.0.0.1',port),0.2).close()
                break
            except OSError:
                time.sleep(0.05)
        def request(path='student_messages.php',role='student',**fields):
            data = urllib.parse.urlencode(fields,doseq=True).encode() if fields else None
            req = urllib.request.Request('http://'+addr+'/'+path,data,{'Cookie':'PHPSESSID='+role})
            with urllib.request.urlopen(req,timeout=5) as res:
                html = res.read().decode()
                assert res.status==200 and 'Fatal error' not in html
                return html
        page = request()
        assert 'inbound_one' in page and 'inbound_two' in page and 'private' not in page
        token = re.search('name="csrf_token" value="([^"]+)"',page)[1]
        def post(action, mid=0, **extra):
            return request(action=action,message_id=mid,csrf_token=token,**extra)
        try:
            request(action='hide',message_id=1)
            raise AssertionError('missing token accepted')
        except HTTPError as e:
            assert e.code==403
        post('read',3)
        post('hide',3)
        assert con.execute('select is_read,receiver_hidden from messages where id=3').fetchone()==(0,0)
        post('read',1)
        assert con.execute('select is_read from messages where id=1').fetchone()==(1,)
        assert 'inbound_two' not in post('hide',2)
        assert con.execute('select sender_hidden,receiver_hidden from messages where id=2').fetchone()==(0,1)
        assert 'inbound_one' in request()
        assert 'پیام خوانده نشده' not in request()
        assert 'آزمون جدید' in post('send',subject='آزمون جدید',message='سلام 🌱')
        assert 'آزمون جدید' not in post('hide',4)
        assert con.execute('select sender_hidden,receiver_hidden from messages where id=4').fetchone()==(1,0)
        assert con.execute('select count(*) from messages').fetchone()==(4,)
        con.executemany("insert into messages(sender_id,receiver_id,subject,message) values (1,2,?,'ok')",
                        [(str(i),) for i in range(30)])
        con.commit()
        assert 'inbound_one' not in request() and 'inbound_one' in request('student_messages.php?page=2')
        assert 'Student' in request('student_login.php')
        assert 'آزمون جدید' in request('admin_panel.php?tab=messages','admin')
        for tab in ['dashboard','homework','exam_files','exam_participants','exam_lessons_view',
                    'homework_progress','bulk_delete_homeworks','backup_restore']:
            assert '<html' in request('admin_panel.php?tab='+tab,'admin'), tab
        for page in ['student_homework','student_progress','student_download_exam','enter_scores']:
            assert '<html' in request(page+'.php'), page
        assert '6,000' in request('report_card.php?exam_id=1')
        admin_mail = 'admin_panel.php?tab=messages'
        def csrf(html):
            return re.search('name="csrf_token" value="([^"]+)"',html)[1]
        admin_token = csrf(request(admin_mail,'admin'))
        def admin_post(action, **kw):
            return request(admin_mail,'admin',action=action,csrf_token=admin_token,**kw)
        admin_post('read', message_id=4)
        assert con.execute('select is_read from messages where id=4').fetchone()==(1,)
        admin_post('hide', message_id=1)
        assert con.execute('select sender_hidden,receiver_hidden from messages where id=1').fetchone()==(1,0)
        admin_post('send',target='all',subject='group notice',message='سلام')
        assert con.execute("select count(*) from messages where subject='group notice'").fetchone()==(2,)
        assert 'group notice' in request()
        ids=[r[0] for r in con.execute("select id from messages where subject='group notice'")]
        admin_post('bulk', **{'ids[]':ids})
        assert 'group notice' not in request(admin_mail,'admin') and 'group notice' in request()
        assert 'inbound_one' in request('student_messages.php?search=inbound_one')
        settings = 'admin_panel.php?tab=overview&exam_id=1'
        assert 'کارنامه‌های سه‌حالته' in request(settings,'admin')
        con.executescript("""
            INSERT INTO lessons(id,name,total_questions,coefficient) VALUES(2,'هوش',10,3);
            INSERT INTO exam_lessons(exam_id,lesson_id) VALUES(1,2);
            INSERT INTO scores(user_id,exam_id,lesson_id,correct,unanswered,approved)
                VALUES(2,1,2,9,1,1),(3,1,2,7,3,1);
        """)
        card = request('view_report.php?exam_id=1')
        assert 'سهم آزمون' in card and '45.00' in card and 'معدل' in card and 'تیزهوشان' in card and 'نمونه دولتی' in card
        fields={'weight[1]':1,'weight[2]':3,'reasoning[2]':'on','grade[2]':18,'grade[3]':19}
        result=request(settings,'admin',csrf_token=admin_token,save_rules=1,
                       sample_reasoning=10,sample_grade=30,gifted_reasoning=50,**fields)
        assert 'قواعد این آزمون ذخیره شد' in result
        card=request('report_card.php?exam_id=1')
        for value in ['82.50','72.00','75.00']:
            assert value in card, value
        con.execute('UPDATE exams SET show_rank=0, show_traz=0')
        con.commit()
        card=request('report_card.php?exam_id=1')
        assert '6,000' not in card and 'رتبه در گروه' not in card
        assert '6,000' in request('report_card.php?user_id=2&exam_id=1','admin')
        con.executescript("""
            INSERT INTO exams(id,name,jalali_date,status) VALUES(2,'new','1404/02/01','active');
            INSERT INTO exam_lessons(exam_id,lesson_id) VALUES(2,1),(2,2);
            UPDATE lessons SET total_questions=40 WHERE id=2;
        """)
        fields={'correct[1]':0,'wrong[1]':0,'correct[2]':9,'wrong[2]':2}
        request('enter_scores.php',csrf_token=token,exam_id=2,submit_scores=1,**fields)
        assert con.execute('select count(*) from scores where exam_id=2').fetchone()==(0,)
        fields['wrong[2]']=1
        request('enter_scores.php',csrf_token=token,exam_id=2,submit_scores=1,**fields)
        assert con.execute('select unanswered,percent from scores where exam_id=2 order by lesson_id').fetchall()==[(20,0),(0,86.67)]
        request('admin_panel.php?tab=backup_restore','admin',csrf_token=admin_token,snapshot=1)
        with sqlite3.connect(next(pathlib.Path(directory).glob('backup-*.sqlite'))) as saved:
            assert saved.execute('PRAGMA integrity_check').fetchone()==('ok',)
        print('Both mailboxes, reports, settings, score entry, student pages and backup passed')
    finally:
        proc.terminate()
        proc.wait()
        con.close()


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as tmp:
        run(tmp)
