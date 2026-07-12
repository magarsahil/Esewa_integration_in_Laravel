<!DOCTYPE html>
<html>

<body>
    <form id="esewaForm" method="POST" action="{{ $formUrl }}">
        @foreach ($fields as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
    </form>
    <script>
        document.getElementById('esewaForm').submit();
    </script>
</body>

</html>
