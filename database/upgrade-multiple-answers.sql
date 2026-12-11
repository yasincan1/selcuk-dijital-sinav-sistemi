USE universite_sinav;
ALTER TABLE question_details DROP CONSTRAINT CONSTRAINT_1;
ALTER TABLE question_details MODIFY correct_answer VARCHAR(9) NULL;
ALTER TABLE question_details ADD CONSTRAINT question_key_valid CHECK((question_type='written' AND correct_answer IS NULL) OR (question_type='test' AND correct_answer IS NOT NULL AND correct_answer REGEXP '^[A-E]([|][A-E]){0,4}$'));