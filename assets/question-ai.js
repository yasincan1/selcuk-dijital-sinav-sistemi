document.querySelectorAll('.question-ai-card').forEach(card => {
  const kind = card.querySelector('select[name$="[kind]"]');
  const sync = () => { card.dataset.kind = kind.value; };
  kind.addEventListener('change', sync);
  sync();
  const page = card.querySelector('input[name$="[source_page]"]');
  const pageLink = card.querySelector('.question-ai-page-link');
  page?.addEventListener('input', () => {
    if (pageLink) pageLink.href = pageLink.href.replace(/#page=\d+$/, `#page=${Math.max(1, Number(page.value) || 1)}`);
  });
});
document.querySelectorAll('.question-ai-extract,.question-ai-preview').forEach(form => {
  form.addEventListener('submit', () => {
    const button = form.querySelector('button[type="submit"]');
    if (!button || !form.checkValidity()) return;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.textContent = form.classList.contains('question-ai-extract') ? 'Sorular okunuyor…' : 'Kaydediliyor…';
  });
});
const preview = document.querySelector('.question-ai-preview');
preview?.addEventListener('submit', () => {
  if (!preview.checkValidity()) return;
  const questions = {};
  preview.querySelectorAll('.question-ai-card').forEach(card => {
    const number = card.dataset.number;
    const options = {};
    for (const letter of 'ABCDE') options[letter] = card.querySelector(`[name="questions[${number}][options][${letter}]"]`).value;
    questions[number] = {
      kind: card.querySelector('select[name$="[kind]"]').value,
      text: card.querySelector('textarea[name$="[text]"]').value,
      points: card.querySelector('input[name$="[points]"]').value,
      answer: card.querySelector('textarea[name$="[answer]"]').value,
      options,
      correct: [...card.querySelectorAll('input[name$="[correct][]"]:checked')].map(input => input.value),
      source_page: card.querySelector('input[name$="[source_page]"]')?.value ?? '0',
      image_refs: [...card.querySelectorAll('input[name$="[image_refs][]"]:checked')].map(input => input.value),
    };
  });
  preview.querySelector('input[name="questions_json"]').value = JSON.stringify(questions);
  preview.querySelectorAll('[name^="questions["]').forEach(field => { field.disabled = true; });
});
