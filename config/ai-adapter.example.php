<?php
// Install an actual provider adapter as C:/xampp/bmu-private/ai-adapter.php.
// Keep provider keys in environment/private configuration, never in the browser.
// The callable receives only the exam document and Bologna outcomes, no student PII.
// Return ['questions'=>[['number'=>1,'text'=>'Original question text',
// 'outcome_id'=>123,'reason'=>'Why this outcome is measured'], ...]].
// All questions must be present; unreadable questions must raise an exception.
return static function(array $request):array {
 throw new RuntimeException('An API provider is not configured.');
};
