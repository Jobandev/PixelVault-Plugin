const api = '/api/v1';

async function readJson(response) {
    const payload = await response.json();
    if (!response.ok) {
        throw Object.assign(new Error(payload.message || 'The request failed.'), {
            status: response.status,
            errors: payload.errors || {},
        });
    }
    return payload.data;
}

export async function publishImage(formData, csrfToken) {
    const { token } = await readJson(await fetch(`${api}/upload-token`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    }));

    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', `${api}/images`);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('Authorization', `Bearer ${token}`);
        request.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        request.timeout = 30_000;
        request.onload = () => {
            const payload = request.response;
            if (request.status === 201 && payload?.data) {
                resolve(payload.data);
            } else {
                reject(Object.assign(new Error(payload?.message || 'Image upload failed.'), {
                    status: request.status,
                    errors: payload?.errors || {},
                }));
            }
        };
        request.onerror = () => reject(new Error('The image could not be uploaded. Check your connection.'));
        request.ontimeout = () => reject(new Error('The image upload timed out.'));
        request.onabort = () => reject(new Error('The image upload was cancelled.'));
        request.send(formData);
    });
}

