import { useState, useEffect } from '@wordpress/element';
import { Button, TextControl, TextareaControl, SelectControl, Spinner } from '@wordpress/components';

const BookForm = ({ book, onSave, onCancel }) => {
    const [ formData, setFormData ] = useState( {
        title: '',
        description: '',
        author: '',
        publication_year: '',
        status: 'available',
    } );
    const [ isSaving, setIsSaving ] = useState( false );
    const [ error, setError ] = useState( '' );

    useEffect( () => {
        if ( book ) {
            setFormData( {
                title: book.title || '',
                description: book.description || '',
                author: book.author || '',
                publication_year: book.publication_year || '',
                status: book.status || 'available',
            } );
        }
    }, [ book ] );

    const handleChange = ( key, value ) => {
        setFormData( { ...formData, [ key ]: value } );
    };

    const handleSubmit = async ( e ) => {
        e.preventDefault();
        setIsSaving( true );
        setError( '' );

        try {
            const isEdit = !! book;
            const url = isEdit 
                ? `${ libraryManagerSettings.root }/${ book.id }`
                : libraryManagerSettings.root;

            const method = isEdit ? 'PUT' : 'POST';

            const response = await fetch( url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': libraryManagerSettings.nonce,
                },
                body: JSON.stringify( formData ),
            } );

            if ( ! response.ok ) {
                const data = await response.json();
                throw new Error( data.message || 'An error occurred.' );
            }

            onSave();
        } catch ( err ) {
            setError( err.message );
        } finally {
            setIsSaving( false );
        }
    };

    return (
        <div className="book-form" style={{ background: '#fff', padding: '20px', boxShadow: '0 1px 1px rgba(0,0,0,0.04)' }}>
            <h2>{ book ? 'Edit Book' : 'Add New Book' }</h2>
            
            { error && (
                <div style={{ color: '#721c24', backgroundColor: '#f8d7da', padding: '10px', marginBottom: '15px', borderRadius: '4px' }}>
                    { error }
                </div>
            ) }

            <form onSubmit={ handleSubmit }>
                <TextControl
                    label="Title"
                    value={ formData.title }
                    onChange={ ( value ) => handleChange( 'title', value ) }
                    required
                />

                <TextareaControl
                    label="Description"
                    value={ formData.description }
                    onChange={ ( value ) => handleChange( 'description', value ) }
                />

                <TextControl
                    label="Author"
                    value={ formData.author }
                    onChange={ ( value ) => handleChange( 'author', value ) }
                    required
                />

                <TextControl
                    label="Publication Year"
                    value={ formData.publication_year }
                    onChange={ ( value ) => handleChange( 'publication_year', value ) }
                    type="number"
                    required
                />

                <SelectControl
                    label="Status"
                    value={ formData.status }
                    options={ [
                        { label: 'Available', value: 'available' },
                        { label: 'Borrowed', value: 'borrowed' },
                        { label: 'Unavailable', value: 'unavailable' },
                    ] }
                    onChange={ ( value ) => handleChange( 'status', value ) }
                />

                <div style={{ marginTop: '20px', display: 'flex', gap: '10px' }}>
                    <Button variant="primary" type="submit" isBusy={ isSaving }>
                        { book ? 'Update Book' : 'Add Book' }
                    </Button>
                    <Button variant="secondary" onClick={ onCancel } disabled={ isSaving }>
                        Cancel
                    </Button>
                </div>
            </form>
        </div>
    );
};

export default BookForm;
