          <dialog id="reportDialog" aria-labelledby="reportTitle">
            <form class="form">
              <h2 id="reportTitle">Report content</h2>
              <label>Reason<textarea name="reason" rows="3" maxlength="500" required></textarea></label>
              <p class="error" role="alert"></p>
              <div class="recipe-actions">
                <button type="submit">Send report</button>
                <button type="button" data-report-cancel>Cancel</button>
              </div>
            </form>
          </dialog>
          <p id="reportFeedback" role="status"></p>
