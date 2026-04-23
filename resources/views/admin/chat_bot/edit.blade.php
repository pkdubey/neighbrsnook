<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Edit Question</title>
</head>
<body>
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="editForm">
                    @csrf
                    @method('PUT')
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Question & Answers</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <!-- Question -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Question Text</label>
                            <input type="text" id="editQuestion" name="question" class="form-control" required>
                        </div>

                        <!-- Answers Container -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Answers</label>
                            <div id="answersContainer"></div>
                            <button type="button" class="btn btn-sm btn-secondary mt-2" onclick="addAnswerField()">
                                + Add Answer
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>
</html>