from pathlib import Path
root = Path(__file__).resolve().parents[1]
layout = (root/'app/Views/layouts/main.php').read_text()
script = (root/'public/assets/student-space.js').read_text()
controller = (root/'app/Controllers/StudentController.php').read_text()
assert 'Terminer ma visite' not in layout and 'student-logout-name' not in layout
assert 'action="<?=url(\'student-logout\')?>"' in layout
assert '<?=csrf_field()?>' in layout
assert '<button type="submit" class="home-link home-reset"><?=icon(\'home\')?> Accueil</button>' in layout
assert layout.count('class="student-session-form"') == 1
assert "form.matches('.student-session-form')" in script and "'student-logout'" in script
logout = controller.split('public function logout()',1)[1].split('public function verify(',1)[0]
assert 'StudentSession::logout()' in logout and "redirect('student')" in logout
print('PASS: single Accueil control; secure POST resets student identity and returns to blank portal.')
