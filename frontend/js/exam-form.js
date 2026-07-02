document.addEventListener('DOMContentLoaded', function() {
    const questionsContainer = document.getElementById('questions-container');
    const addQuestionBtn = document.getElementById('add-question');
    let questionCount = 1;

    // Fonction pour créer un nouveau template de question
    function createQuestionTemplate(index) {
        const template = document.createElement('div');
        template.className = 'question-template';
        template.innerHTML = `
            <div class="form-group">
                <label>Question</label>
                <input type="text" name="questions[${index}][text]" required>
            </div>

            <div class="form-group">
                <label>Type de question</label>
                <select name="questions[${index}][type]" class="question-type" required>
                    <option value="multiple_choice">Choix multiple</option>
                    <option value="true_false">Vrai/Faux</option>
                    <option value="short_answer">Réponse courte</option>
                </select>
            </div>

            <div class="form-group">
                <label>Points</label>
                <input type="number" name="questions[${index}][points]" required min="1" value="1">
            </div>

            <div class="answers-container">
                <div class="answer-template">
                    <input type="text" name="questions[${index}][answers][0][text]" placeholder="Réponse" required>
                    <label>
                        <input type="radio" name="questions[${index}][correct_answer]" value="0" required>
                        Correct
                    </label>
                    <button type="button" class="remove-answer">Supprimer</button>
                </div>
            </div>
            <button type="button" class="add-answer">Ajouter une réponse</button>
        `;

        // Gérer le changement de type de question
        const questionType = template.querySelector('.question-type');
        questionType.addEventListener('change', function() {
            updateAnswersContainer(this);
        });

        return template;
    }

    // Fonction pour créer un nouveau template de réponse
    function createAnswerTemplate(questionIndex, answerIndex) {
        const template = document.createElement('div');
        template.className = 'answer-template';
        template.innerHTML = `
            <input type="text" name="questions[${questionIndex}][answers][${answerIndex}][text]" placeholder="Réponse" required>
            <label>
                <input type="radio" name="questions[${questionIndex}][correct_answer]" value="${answerIndex}" required>
                Correct
            </label>
            <button type="button" class="remove-answer">Supprimer</button>
        `;

        // Gérer la suppression de la réponse
        const removeBtn = template.querySelector('.remove-answer');
        removeBtn.addEventListener('click', function() {
            template.remove();
        });

        return template;
    }

    // Fonction pour mettre à jour le conteneur de réponses en fonction du type de question
    function updateAnswersContainer(questionTypeSelect) {
        const answersContainer = questionTypeSelect.closest('.question-template').querySelector('.answers-container');
        const questionIndex = Array.from(questionTypeSelect.closest('.question-template').parentNode.children).indexOf(questionTypeSelect.closest('.question-template'));
        
        answersContainer.innerHTML = '';

        switch (questionTypeSelect.value) {
            case 'multiple_choice':
                // Ajouter 4 réponses par défaut pour choix multiple
                for (let i = 0; i < 4; i++) {
                    answersContainer.appendChild(createAnswerTemplate(questionIndex, i));
                }
                break;
            case 'true_false':
                // Ajouter Vrai/Faux
                const trueAnswer = createAnswerTemplate(questionIndex, 0);
                const falseAnswer = createAnswerTemplate(questionIndex, 1);
                trueAnswer.querySelector('input[type="text"]').value = 'Vrai';
                falseAnswer.querySelector('input[type="text"]').value = 'Faux';
                answersContainer.appendChild(trueAnswer);
                answersContainer.appendChild(falseAnswer);
                break;
            case 'short_answer':
                // Ajouter une seule réponse pour réponse courte
                answersContainer.appendChild(createAnswerTemplate(questionIndex, 0));
                break;
        }
    }

    // Ajouter une nouvelle question
    addQuestionBtn.addEventListener('click', function() {
        const newQuestion = createQuestionTemplate(questionCount);
        questionsContainer.appendChild(newQuestion);
        questionCount++;
    });

    // Gérer l'ajout de réponses
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-answer')) {
            const questionTemplate = e.target.closest('.question-template');
            const questionIndex = Array.from(questionTemplate.parentNode.children).indexOf(questionTemplate);
            const answersContainer = questionTemplate.querySelector('.answers-container');
            const answerCount = answersContainer.children.length;
            
            answersContainer.appendChild(createAnswerTemplate(questionIndex, answerCount));
        }
    });

    // Gérer la suppression de réponses
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-answer')) {
            const answerTemplate = e.target.closest('.answer-template');
            answerTemplate.remove();
        }
    });
}); 